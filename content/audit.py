"""Crawl the live site and report technical SEO defects."""
import re, subprocess, json, collections, sys
from concurrent.futures import ThreadPoolExecutor

BASE="https://thedesigntools.site"
def fetch(u):
    r=subprocess.run(["curl","-s","-L","-w","\n__C__%{http_code}","--max-time","40",u],
                     capture_output=True,text=True,stdin=subprocess.DEVNULL)
    out=r.stdout; i=out.rfind("\n__C__")
    return (out[:i] if i>0 else out, out[i+6:].strip() if i>0 else "0")

seeds=set()
sm,_=fetch(f"{BASE}/sitemap_index.xml")
subs=re.findall(r"<loc>([^<]+)</loc>", sm)
with ThreadPoolExecutor(12) as ex:
    for s,_ in ex.map(fetch, subs):
        seeds.update(re.findall(r"<loc>([^<]+)</loc>", s))
seeds={u for u in seeds if not u.endswith(".xml")}
print(f"sitemap URLs: {len(seeds)}", file=sys.stderr)

sample=sorted(seeds)
if len(sample)>160:
    step=max(1,len(sample)//160); sample=sample[::step][:160]

def audit(u):
    h,code=fetch(u)
    t=re.findall(r"<title[^>]*>(.*?)</title>",h,re.S)
    d=re.findall(r'name=["\']description["\'][^>]*content=["\']([^"\']*)',h)
    c=re.findall(r'rel=["\']canonical["\'][^>]*href=["\']([^"\']*)',h)
    rb=re.findall(r'name=["\']robots["\'][^>]*content=["\']([^"\']*)',h)
    h1=re.findall(r"<h1[^>]*>(.*?)</h1>",h,re.S)
    imgs=re.findall(r"<img\b[^>]*>",h)
    links=set(re.findall(r'href="(https://thedesigntools\.site/[^"#?]*)"',h))
    return dict(url=u,code=code,
        title=(re.sub("<[^>]+>","",t[0]).strip() if t else ""), ntitle=len(t),
        desc=(d[0] if d else ""), ncanon=len(c), robots=(rb[0] if rb else ""),
        nh1=len(h1), ogimg=len(re.findall(r'property=["\']og:image["\']',h)),
        nimgs=len(imgs), noalt=len([i for i in imgs if not re.search(r'\balt=',i)]),
        links=sorted(links))

rows=[]
with ThreadPoolExecutor(12) as ex:
    for r in ex.map(audit, sample): rows.append(r)

lg=collections.Counter()
for r in rows:
    for l in r["links"]: lg[l]+=1
json.dump(dict(rows=rows, links=dict(lg), sitemap=sorted(seeds)), open("audit.json","w"))
print(f"audited {len(rows)} pages", file=sys.stderr)
