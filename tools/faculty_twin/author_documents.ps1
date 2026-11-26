param([ValidateSet('PILOT','FACULTY_MINI','FACULTY_FULL')][string]$Profile='FACULTY_FULL')
$ErrorActionPreference='Stop'
$base='\\wsl.localhost\Ubuntu-24.04\home\wann\Projects\Smart-Thesis-Faculty-Digital-Twin'
$generator='\\wsl.localhost\Ubuntu-24.04\home\wann\Projects\Smart-Thesis-faculty-digital-twin-dev\tools\faculty_twin\documents.py'
$runtime=Join-Path $env:USERPROFILE '.cache\codex-runtimes\codex-primary-runtime'
$python=Join-Path $runtime 'dependencies\python\python.exe'
$node=Join-Path $runtime 'dependencies\node\bin\node.exe'
$marker=Join-Path $runtime 'plugins\openai-primary-runtime\plugins\pdf\skills\pdf\container_tools\mark_artifact_operation_started.mjs'
$state=Get-Content -LiteralPath (Join-Path $base 'private\state.json') -Raw | ConvertFrom-Json
$approved=@(Get-Content -LiteralPath (Join-Path $base ('private\approved_'+$state.database+'.json')) -Raw | ConvertFrom-Json)
for($start=0;$start -lt $approved.Count;$start+=20){$count=[Math]::Min(20,$approved.Count-$start);& $node $marker --operation-kind create --expected-output-count ($count*5) --output-format pdf;if($LASTEXITCODE -ne 0){throw 'PDF marker failed'};& $python $generator $base $Profile $start $count;if($LASTEXITCODE -ne 0){throw 'PDF author failed'}}
