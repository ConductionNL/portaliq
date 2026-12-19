import sys,re
s=open(sys.argv[1]).read()
for m in re.findall(r'<script[^>]*>(.*?)</script>',s,re.S):
    m=re.sub(r'\s+',' ',m)
    # keep only quoted strings and keys
    strs=re.findall(r"(\w+):\s*'([^']*)'|(\w+):\s*\"([^\"]*)\"",m)
    print(' | '.join((a or c)+'='+(b or d) for a,b,c,d in strs)[:int(sys.argv[2]) if len(sys.argv)>2 else 4000])
