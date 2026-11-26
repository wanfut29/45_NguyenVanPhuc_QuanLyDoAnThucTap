"""Independent QR decode from PNG and rasterized PDF. Requires Pillow, zxing-cpp, pdfplumber and Poppler."""
import argparse,json,subprocess,tempfile
from pathlib import Path
from PIL import Image
import zxingcpp
import pdfplumber

p=argparse.ArgumentParser()
p.add_argument("--evidence",required=True)
p.add_argument("--pdftoppm",required=True)
a=p.parse_args()
root=Path(a.evidence)
manifest=json.loads((root/"manifest.json").read_text(encoding="utf-8"))
renderroot=Path(tempfile.mkdtemp(prefix="pdf-render-",dir=root))
results=[]
def record(ok,label):
    results.append({"pass":bool(ok),"check":label})
    print(("PASS " if ok else "FAIL ")+label)
def decoded(path):
    with Image.open(path) as im:
        return [r.text for r in zxingcpp.read_barcodes(im)]
s=manifest["standalone"]
record(decoded(root/s["file"])==[s["payload"]],"standalone PNG payload")
pdf_checks=[]
for item in manifest["pdfs"]:
    pdf=root/item["file"]
    reader=pdfplumber.open(str(pdf))
    prefix=renderroot/(pdf.stem+"-render")
    subprocess.run([a.pdftoppm,"-r","200","-png",str(pdf),str(prefix)],check=True,capture_output=True)
    pages=sorted(renderroot.glob(prefix.name+"-*.png"))
    payloads=[v for page in pages for v in decoded(page)]
    text=" ".join(" ".join(page.extract_text() or "" for page in reader.pages).split())
    if item["unavailable"]:
        ok=not payloads and "NOT_AVAILABLE" in text
    else:
        ok=payloads==[item["payload"]]
        record(ok,"PDF exported QR decode "+pdf.name)
    record(ok and len(pages)==len(reader.pages)==1 and "GIẤY GIỚI THIỆU" in text,"actual PDF render "+pdf.name)
    pdf_checks.append({"file":item["file"],"pages":len(pages),"payloads":payloads,"pass":ok})
out={"rendered_dir":str(renderroot),"checks":results,"pdfs":pdf_checks,"passed":sum(r["pass"] for r in results),"total":len(results)}
(root/"decode-results.json").write_text(json.dumps(out,indent=2,ensure_ascii=False),encoding="utf-8")
print("QR_PDF_CHECKS",str(out["passed"])+"/"+str(out["total"]))
raise SystemExit(0 if out["passed"]==out["total"] else 1)
