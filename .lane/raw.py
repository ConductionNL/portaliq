import sys,re
s=open(sys.argv[1]).read()
for m in re.findall(r'<script[^>]*>(.*?)</script>',s,re.S):
    m=re.sub(r"<path[^>]*>(</path>)?|<circle[^>]*>(</circle>)?|<rect[^>]*>(</rect>)?",'',m)
    m=re.sub(r'\s+',' ',m)
    print(m[:int(sys.argv[2])])
