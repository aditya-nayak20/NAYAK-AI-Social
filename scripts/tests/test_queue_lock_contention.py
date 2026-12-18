"""Phase 84 opt-in local MySQL lock-contention test; no task creation or publishing."""
import argparse
import concurrent.futures
import json
import os
from pathlib import Path
import subprocess
import sys
import time

ROOT=Path(__file__).resolve().parents[2]
PROBE=ROOT/"backend/php/cli/probe_queue_lock.php"

def probe(php,hold,timeout):
    started=time.monotonic()
    try:
        p=subprocess.run([php,str(PROBE),str(hold)],capture_output=True,text=True,
                         timeout=timeout,check=False)
        raw=p.stdout.strip() if p.returncode==0 else p.stderr.strip()
        try: detail=json.loads(raw)
        except (ValueError,TypeError): detail={"status":"error","message":"Invalid probe response"}
        return {"ok":p.returncode==0 and detail.get("status")=="ok" and detail.get("transaction_committed") is True and detail.get("read_only") is True,
                "wall_ms":round((time.monotonic()-started)*1000,2),"detail":detail}
    except (subprocess.TimeoutExpired,OSError) as e:
        return {"ok":False,"detail":{"status":"error","message":type(e).__name__}}

def main():
    ap=argparse.ArgumentParser()
    ap.add_argument("--live",action="store_true",help="Explicit opt-in: connects to local MySQL and locks cursor without writes")
    ap.add_argument("--php",default=os.environ.get("PHP_BIN","php"))
    ap.add_argument("--workers",type=int,default=4)
    ap.add_argument("--hold-ms",type=int,default=250)
    args=ap.parse_args()
    if not (1<=args.workers<=8 and 0<=args.hold_ms<=1000):
        ap.error("workers 1..8, hold-ms 0..1000")
    if not PROBE.is_file():print("FAIL: missing PHP probe");return 1
    if not args.live:
        print("SAFE DRY RUN: probe exists; no DB requests executed. Add --live to test local cursor contention.")
        return 0
    with concurrent.futures.ThreadPoolExecutor(max_workers=args.workers) as pool:
        results=list(pool.map(lambda _:probe(args.php,args.hold_ms,12),range(args.workers)))
    passed=sum(x["ok"] for x in results)
    print(json.dumps({"workers":args.workers,"passed":passed,"failed":len(results)-passed,
      "max_lock_wait_ms":max((x["detail"].get("lock_wait_ms",0) for x in results),default=0),
      "results":results,"note":"Cursor lock test only; does not prove admission fairness or deadlock-free task creation."},indent=2))
    return 0 if passed==len(results) else 1

if __name__=="__main__":sys.exit(main())
