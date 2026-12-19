import sys,re,html
from html.parser import HTMLParser
class P(HTMLParser):
    def __init__(s): super().__init__(); s.out=[]; s.skip=0
    def handle_starttag(s,t,a):
        if t in('script','style'): s.skip+=1
        if t in('div','p','li','tr','h1','h2','h3','h4','section','header','footer','nav','button','a','td','th','br'): s.out.append('\n')
    def handle_endtag(s,t):
        if t in('script','style'): s.skip-=1
    def handle_data(s,d):
        if not s.skip and d.strip(): s.out.append(d.strip()+' ')
p=P(); p.feed(open(sys.argv[1]).read())
t=''.join(p.out); t=re.sub(r'\n\s*\n+','\n',t)
print(t)
