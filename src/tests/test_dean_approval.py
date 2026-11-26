"""Dean unlock HTTP/SQL acceptance on a provisioned, disposable Smart-Thesis QA runtime."""
from argparse import ArgumentParser
from html.parser import HTMLParser
import json
from pathlib import Path
import re
import subprocess
import sys


class Inputs(HTMLParser):
    def __init__(self, body):
        super().__init__()
        self.fields = {}
        self.feed(body)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'input' and attrs.get('name'):
            self.fields[attrs['name']] = attrs.get('value', '')


def main():
    parser = ArgumentParser()
    parser.add_argument('--runtime-out', type=Path, required=True)
    parser.add_argument('--qa-dir', type=Path, required=True)
    parser.add_argument('--expected-commit', required=True)
    parser.add_argument('--output', type=Path, required=True)
    args = parser.parse_args()
    sys.path.insert(0, str(args.qa_dir))
    from scripts.http_adapter import Http

    private = args.runtime_out.with_name(args.runtime_out.name + '.private')
    state = json.loads((private / 'state.json').read_text())
    accounts = json.loads((private / 'accounts.json').read_text())
    run = state['run']
    assert re.fullmatch(r'[a-f0-9]{12}', run)
    assert state['source_commit'] == args.expected_commit
    assert state['web'] == 'st-qa-web-' + run
    assert state['databases']['main'] == 'st_cert_grading_20261101_qa_' + run
    assert re.fullmatch(r'http://127\.0\.0\.1:\d+', state['base_url'])

    def docker(*command):
        return subprocess.check_output(['docker', *command], text=True, timeout=30).strip()

    assert docker('inspect', state['web'], '--format', '{{index .Config.Labels "smartthesis.qa.run"}}') == run
    db_name = json.dumps(state['databases']['main'])
    guard = """
if (getenv('APP_ENV') !== 'test' || getenv('QA_DISPOSABLE') !== '1') exit(78);
require '/var/www/src/config/db.php';
if ($conn->query('SELECT DATABASE()')->fetchColumn() !== """ + db_name + """) exit(78);
"""

    def php(code):
        return docker('exec', state['web'], 'php', '-r', guard + code)

    php(r"""
$repo = new \SmartThesis\Modules\Evaluation\Infrastructure\SqlAcademicAssessmentRepository(
    \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance()
);
$repo->transaction(function () use ($repo, $conn) {
    foreach ([8510 => 8201, 8511 => 8202] as $id => $lecturer) {
        $row = $repo->registration($id, true);
        if (!$row || (int)$row['lecturer_id'] !== $lecturer || $row['status'] !== 'approved'
            || $row['grading_status'] === 'finalized' || $repo->records($id) || $repo->grade($id)) {
            throw new RuntimeException('Expected fresh owned fixture');
        }
        $conn->prepare("UPDATE registrations SET grading_status='finalized' WHERE id=?")->execute([$id]);
        $conn->prepare("INSERT INTO grades(registration_id,type,final_score) VALUES(?,'thesis',8.0)")->execute([$id]);
        $minutes = $repo->append($id, 8301, 'MINUTES', null, ['fixture' => 'SYNTHETIC'], 8301);
        $repo->append($id, 8301, 'FINAL_RESULT', null, ['minutes_id' => (int)$minutes['id'], 'summary' => ['score' => 8.0]], 8301);
    }
});
""")

    def snapshot(registration):
        assert registration in (8510, 8511)
        return json.loads(php("""
$id = """ + str(registration) + """;
function rows($sql, $id) {
    global $conn;
    $q = $conn->prepare($sql); $q->execute([$id]);
    return $q->fetchAll(PDO::FETCH_ASSOC);
}
echo json_encode([
 'registration' => rows('SELECT status,grading_status FROM registrations WHERE id=?', $id)[0],
 'grade' => rows('SELECT * FROM grades WHERE registration_id=?', $id)[0],
 'records' => rows('SELECT id,kind,actor_id,approved_by,content FROM academic_assessment_records WHERE registration_id=? ORDER BY id', $id),
 'audit' => rows("SELECT id,user_id,action,old_value,new_value FROM audit_logs WHERE entity_id=? AND entity_type='academic_assessment' ORDER BY id", $id),
], JSON_THROW_ON_ERROR);
"""))

    def login(actor):
        client = Http(state['base_url'])
        assert client.login(accounts[str(actor)])['status'] == 302
        return client

    dean = login(8301)
    page = dean.call('/dean/dashboard.php')
    assert page['status'] == 200
    token = re.search(r'const csrfToken\s*=\s*"([^"]+)"', page['body']).group(1)
    results = []
    for label, registration, lecturer, decision in [
        ('TC-DEAN-01', 8510, 8201, 'approve'),
        ('TC-DEAN-02', 8511, 8202, 'reject'),
    ]:
        supervisor = login(lecturer)
        form = supervisor.call(f'/lecturer/grading_form.php?reg_id={registration}')
        assert form['status'] == 200 and 'LOCKED' in form['body']
        assert 'action="request_unlock.php"' in form['body']
        lecturer_token = Inputs(form['body']).fields['csrf_token']
        request = supervisor.call('/lecturer/request_unlock.php', {
            'reg_id': registration, 'reason': 'Synthetic supervisor request', 'csrf_token': lecturer_token,
        })
        assert request['status'] == 200, ('request', request['status'], request['body'][:200])
        before = snapshot(registration)
        record = next(x for x in before['records'] if x['kind'] == 'UNLOCK_REQUEST')
        request_id = int(record['id'])
        assert int(record['actor_id']) == lecturer
        payload = {'reg_id': registration, 'request_id': request_id, 'decision': decision,
                   'reason': f'Synthetic {decision} reason', 'csrf_token': token}
        endpoint = '/lecturer/approve_unlock.php'
        assert before['audit'][-1]['action'] == 'request_unlock'
        assert int(before['audit'][-1]['user_id']) == lecturer
        assert supervisor.call(endpoint, {**payload, 'csrf_token': lecturer_token})['status'] == 403
        assert dean.call(endpoint, {**payload, 'reason': ' '})['status'] == 422
        assert snapshot(registration) == before
        assert dean.call(endpoint, {**payload, 'csrf_token': 'invalid'})['status'] == 403
        assert snapshot(registration) == before
        # Exercise compatibility with callers that omit the approval decision.
        wire_payload = {k: v for k, v in payload.items() if k != 'decision'} if decision == 'approve' else payload
        response = dean.call(endpoint, wire_payload)
        assert response['status'] == 200 and json.loads(response['body'])['status'] == 'success', (label, response['status'], response['body'][:200])
        after = snapshot(registration)
        expected = 'UNLOCK_APPROVAL' if decision == 'approve' else 'UNLOCK_REJECTION'
        event = after['records'][-1]
        content = json.loads(event['content'])
        assert len(after['records']) == len(before['records']) + 1
        assert event['kind'] == expected and int(event['actor_id']) == 8301 and int(event['approved_by']) == 8301
        assert content['request_id'] == request_id
        reason_key = 'approval_reason' if decision == 'approve' else 'rejection_reason'
        assert content[reason_key] == payload['reason']
        assert before['registration']['grading_status'] == 'finalized'
        assert after['registration']['grading_status'] == ('pending' if decision == 'approve' else 'finalized')
        assert after['registration']['status'] == before['registration']['status']
        assert after['grade']['final_score'] == before['grade']['final_score']
        if decision == 'reject':
            assert after['grade'] == before['grade']
        audit = after['audit'][-1]
        assert len(after['audit']) == len(before['audit']) + 1
        assert int(audit['user_id']) == 8301 and audit['action'] == decision + '_unlock'
        assert json.loads(audit['new_value'])['record_id'] == int(event['id'])
        assert dean.call(endpoint, payload)['status'] == 422
        opposite = 'reject' if decision == 'approve' else 'approve'
        assert dean.call(endpoint, {**payload, 'decision': opposite})['status'] == 422
        assert snapshot(registration) == after
        listing = dean.call('/admin/unlock_requests.php')
        assert listing['status'] == 200 and payload['reason'] in listing['body']
        assert f'name="request_id" value="{request_id}"' not in listing['body']
        results.append({'id': label, 'status': 'PASS', 'http': response['status'], 'request_http': request['status'],
                        'before': before['registration'], 'after': after['registration'], 'grade_unchanged_on_reject': decision != 'reject' or before['grade'] == after['grade'],
                        'record_kind': expected, 'audit': audit, 'duplicate_and_conflicting_decision': 422})

        if decision == 'approve':
            form = supervisor.call(f'/lecturer/grading_form.php?reg_id={registration}')
            fields = Inputs(form['body']).fields
            assert form['status'] == 200 and fields['action'] == 'save_draft'
            draft = supervisor.call('/lecturer/save_grading.php', {**fields, 'remark': 'Synthetic neutral draft', 'evidence_refs': ''})
            assert draft['status'] == 200 and json.loads(draft['body'])['ok'] is True
            official = supervisor.call('/lecturer/save_grading.php', {**fields, 'action': 'finalize'})
            assert official['status'] == 422 and json.loads(official['body'])['code'] == 'POLICY_PENDING'
            now = snapshot(registration)
            assert now['grade'] == after['grade'] and now['registration'] == after['registration']
            results.append({'id': 'NEUTRAL-DRAFT', 'status': 'PASS', 'draft_http': draft['status'],
                            'finalize_http': official['status'], 'finalize_code': 'POLICY_PENDING'})

    args.output.write_text(json.dumps({'source_commit': state['source_commit'], 'results': results}, indent=2, ensure_ascii=False))
    for result in results:
        print(result['id'], result['status'])


if __name__ == '__main__':
    main()
