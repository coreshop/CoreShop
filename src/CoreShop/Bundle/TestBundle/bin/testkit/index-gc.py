#!/usr/bin/env python3
"""CoreShop testing kit: removes search-index documents of elements that no longer exist in a lane's database.

Runs that purge the database without synchronous indexing (suites without hook.studio_state, the
domain profile, interrupted runs) leave documents behind. Studio lists them as empty rows, and a
scenario that later finds one by its path opens an element that is gone ("Element not found").

Usage: index-gc.py <index prefix> <database>     e.g. index-gc.py l2_pimcore_ coreshop_test_l2
Prints one line: removed counts per element type. OpenSearch and the database server come from the environment of
env.sh (TESTKIT_OPENSEARCH_URL, TESTKIT_DB_CONTAINER or TESTKIT_DB_HOST/PORT, TESTKIT_DB_USER/PASSWORD).
"""
import json
import os
import subprocess
import sys
import urllib.request

ES = os.environ.get("TESTKIT_OPENSEARCH_URL") or "http://127.0.0.1:19200"
prefix, database = sys.argv[1], sys.argv[2]

# alias suffix -> table holding the element ids
TYPES = {"data-object": "objects", "asset": "assets", "document": "documents"}


def es(method, path, body=None):
    data = json.dumps(body).encode() if body is not None else None
    request = urllib.request.Request(ES + path, data=data, method=method, headers={"Content-Type": "application/json"})
    with urllib.request.urlopen(request, timeout=60) as response:
        return json.load(response)


def db_ids(table):
    user = os.environ.get("TESTKIT_DB_USER", "root")
    password = os.environ.get("TESTKIT_DB_PASSWORD", "root")
    container = os.environ.get("TESTKIT_DB_CONTAINER", "coreshop-studio-behat-db")
    query = ["mysql", f"-u{user}", f"-p{password}", "-N", "-e", f"SELECT id FROM {database}.{table}"]
    if container:
        command = ["docker", "exec", container] + query
    else:
        command = query[:1] + [f"-h{os.environ.get('TESTKIT_DB_HOST', '127.0.0.1')}", f"-P{os.environ.get('TESTKIT_DB_PORT', '3306')}"] + query[1:]
    out = subprocess.run(command, capture_output=True, text=True, check=True).stdout.split()
    return {int(x) for x in out}


summary = []
for alias, table in TYPES.items():
    index = prefix + alias
    try:
        es("POST", f"/{index}/_refresh")
        result = es("POST", f"/{index}/_search?scroll=1m", {"size": 5000, "_source": False, "query": {"match_all": {}}})
    except Exception:
        summary.append(f"{alias}: no index")
        continue

    ids = []
    while result["hits"]["hits"]:
        ids += [(hit["_index"], hit["_id"]) for hit in result["hits"]["hits"]]
        result = es("POST", "/_search/scroll", {"scroll": "1m", "scroll_id": result["_scroll_id"]})

    existing = db_ids(table)
    stale = [(i, d) for i, d in ids if d.isdigit() and int(d) not in existing]

    by_index = {}
    for i, d in stale:
        by_index.setdefault(i, []).append(d)
    for i, docs in by_index.items():
        es("POST", f"/{i}/_delete_by_query?refresh=true", {"query": {"ids": {"values": docs}}})

    summary.append(f"{alias}: {len(stale)} of {len(ids)} removed")

print(f"{prefix} ({database}): " + ", ".join(summary))
