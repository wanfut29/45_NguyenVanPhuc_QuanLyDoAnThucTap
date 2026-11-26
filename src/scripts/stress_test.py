import requests
import time
import json
import concurrent.futures
from statistics import mean, median

# --- CONFIGURATION ---
TARGET_URL = "http://localhost/ThesisWeb/api/ai_suggest.php"
TOTAL_REQUESTS = 100  # Default to 100 for safety, change to 100000 for full test
CONCURRENCY = 10      # Number of parallel threads
SESSION_COOKIE = "PHPSESSID=your_session_id_here" # Get this from browser or test_ai_api_proper.php

PAYLOAD = {
    "text": "Xây dựng hệ thống quản lý đề tài bằng PHP và MySQL",
    "type": "topics",
    "limit": 5
}

HEADERS = {
    "Content-Type": "application/json",
    "Cookie": SESSION_COOKIE
}

def make_request(request_id):
    start = time.perf_counter()
    try:
        response = requests.post(TARGET_URL, json=PAYLOAD, headers=HEADERS, timeout=10)
        end = time.perf_counter()
        duration = (end - start) * 1000 # to ms
        return {
            "id": request_id,
            "status": response.status_code,
            "duration": duration,
            "success": response.status_code == 200
        }
    except Exception as e:
        end = time.perf_counter()
        return {
            "id": request_id,
            "status": "error",
            "duration": (end - start) * 1000,
            "success": False,
            "error": str(e)
        }

def run_stress_test(total, concurrency):
    print(f"Starting Stress Test: {total} requests with concurrency {concurrency}")
    print(f"Target URL: {TARGET_URL}")
    
    results = []
    start_time = time.perf_counter()
    
    with concurrent.futures.ThreadPoolExecutor(max_workers=concurrency) as executor:
        futures = [executor.submit(make_request, i) for i in range(total)]
        
        count = 0
        for future in concurrent.futures.as_completed(futures):
            results.append(future.result())
            count += 1
            if count % 10 == 0 or count == total:
                print(f"Progress: {count}/{total} ({(count/total)*100:.1f}%)", end="\r")
    
    end_time = time.perf_counter()
    total_time = end_time - start_time
    
    # Calculate stats
    durations = [r['duration'] for r in results if r['success']]
    success_count = sum(1 for r in results if r['success'])
    error_count = total - success_count
    
    print("\n\n" + "="*40)
    print("STRESS TEST RESULTS")
    print("="*40)
    print(f"Total Requests:      {total}")
    print(f"Successful:          {success_count}")
    print(f"Failed/Error:        {error_count}")
    print(f"Total Time:          {total_time:.2f} seconds")
    print(f"Throughput (RPS):    {total/total_time:.2f} req/s")
    
    if durations:
        print("-"*40)
        print(f"Avg Response Time:   {mean(durations):.2f} ms")
        print(f"Median Response Time:{median(durations):.2f} ms")
        print(f"Min Response Time:   {min(durations):.2f} ms")
        print(f"Max Response Time:   {max(durations):.2f} ms")
    print("="*40)

if __name__ == "__main__":
    # Check if we need to get session from the PHP test file
    # For now, instructions will tell the user to update the cookie.
    run_stress_test(TOTAL_REQUESTS, CONCURRENCY)
