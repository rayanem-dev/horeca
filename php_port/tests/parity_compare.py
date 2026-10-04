import json,re,sys
from collections import Counter
a=json.load(open('/tmp/parity_node.json')); b=json.load(open('/tmp/parity_php.json'))
def clean(s):
    s=re.sub(r'\b[A-Z]{2,6}-[0-9A-F]{8}\b','ID',s); s=re.sub(r'[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}','UUID',s)
    s=re.sub(r'\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(\.\d+)?Z?','TS',s); s=re.sub(r'\b[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}\b','SEAL',s); s=re.sub(r'[0-9a-f]{64}','TOKEN',s)
    return s
def norm(x):
    if isinstance(x,dict): return {clean(k):norm(v) for k,v in x.items() if v is not None and v!=''}
    if isinstance(x,list): return [norm(v) for v in x]
    if isinstance(x,str): return clean(x)
    if isinstance(x,int) and not isinstance(x,bool) and len(str(x))>=10: return str(x)
    if isinstance(x,float) and x==int(x): return int(x)
    return x
SKIP=('bdd.','assistant.etat','|login')
diffs=[]
def diff(x,y,path):
    if isinstance(x,dict) and isinstance(y,dict):
        for k in sorted(set(x)|set(y)):
            if k not in x: diffs.append((path+'.'+k,'<absent>',json.dumps(y[k],ensure_ascii=False)[:160]))
            elif k not in y: diffs.append((path+'.'+k,json.dumps(x[k],ensure_ascii=False)[:160],'<absent>'))
            else: diff(x[k],y[k],path+'.'+k)
    elif isinstance(x,list) and isinstance(y,list):
        cx=Counter(json.dumps(i,sort_keys=True,ensure_ascii=False) for i in x); cy=Counter(json.dumps(i,sort_keys=True,ensure_ascii=False) for i in y)
        ox=list((cx-cy).elements()); oy=list((cy-cx).elements())
        if ox or oy: diffs.append((path+'[]','NODE-ONLY '+str(len(ox))+': '+(ox[0][:200] if ox else ''),'PHP-ONLY '+str(len(oy))+': '+(oy[0][:200] if oy else '')))
    elif x!=y: diffs.append((path,json.dumps(x,ensure_ascii=False)[:160],json.dumps(y,ensure_ascii=False)[:160]))
for k in sorted(set(a['out'])|set(b['out'])):
    if any(t in k for t in SKIP): continue
    diff(norm(a['out'].get(k)),norm(b['out'].get(k)),k)
byk=Counter(d[0].split('|')[1].split('.')[0] if '|' in d[0] else d[0] for d in diffs)
seen=set(); shown=0
lim=int(sys.argv[1]) if len(sys.argv)>1 else 15
for d in diffs:
    act=d[0].split('|',1)[1]
    if act in seen: continue
    seen.add(act); shown+=1
    if shown<=lim: print(d[0],'\n   NODE:',d[1],'\n   PHP :',d[2])
print('chemins différents:',len(diffs),'sur',len(a['out']),'réponses ; actions distinctes concernées:',len(seen))
ca,cb=a['counts'],b['counts']
print('tables avec nombre de lignes différent:',{k:(ca.get(k),cb.get(k)) for k in set(ca)|set(cb) if ca.get(k,0)!=cb.get(k,0)})
