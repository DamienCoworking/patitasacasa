from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
F=TTFont('bubblegum-sans-latin-400-normal.woff2'); gs=F.getGlyphSet(); cm=F.getBestCmap(); upm=F['head'].unitsPerEm
def text(t,cx,y,size,fill,track=0,anchor='middle'):
    s=size/upm; adv=[gs[cm[ord(c)]].width*s+track for c in t]; w=sum(adv)-track
    x=cx-w/2 if anchor=='middle' else cx
    out=[]
    for c,a in zip(t,adv):
        p=SVGPathPen(gs,ntos=lambda v:('%.1f'%v).rstrip('0').rstrip('.')); gs[cm[ord(c)]].draw(TransformPen(p,(s,0,0,-s,x,y))); out.append(p.getCommands()); x+=a
    return f'<path fill="{fill}" d="{"".join(out)}"/>',w

STONE='#A8722A';STONE2='#BA863B';LIGHT='#CFA258';PALE='#F3D9A4';DEEP='#8A5714';RING='#B5802F';SKY='#FFEFE1';INK='#633312'
def merlons(x0,x1,y,w=15,gap=23,h=15,fill=STONE):
    s='';x=x0
    while x+w<=x1+1: s+=f'M{x:.0f} {y+1}v-{h+1}h{w}v{h+1}z'; x+=w+gap
    return f'<path fill="{fill}" d="{s}"/>'
def arch(x,w,top,base,fill): 
    r=w/2
    return f'M{x} {base}V{top+r}a{r} {r} 0 0 1 {w} 0V{base}z'
def scene(base=612):
    s=f'<rect x="20" y="20" width="960" height="{base-20}" fill="{SKY}"/>'
    # nubes
    s+='<path fill="#fff" d="M396 300a22 22 0 0 1 4-43 40 40 0 0 1 75-14 33 33 0 0 1 45 30 14 14 0 0 1-4 27z"/>'
    s+='<path fill="#fff" d="M618 196a22 22 0 0 1 4-43 42 42 0 0 1 78-13 33 33 0 0 1 46 29 15 15 0 0 1-5 27z"/>'
    # murallas
    s+=f'<path fill="{STONE}" d="M230 {base}V418h420l50-38h290v{base-380}z"/>'
    s+=merlons(392,648,418)+merlons(704,960,380)
    s+=f'<path fill="{STONE2}" d="M470 {base}V500h240v{base-500}z"/>'
    # ermita y tejados
    s+=f'<path fill="{LIGHT}" d="M236 410h60v-16h-60zM236 454h240l-14-26H236zM236 500h262l-22-26H236z"/><path fill="{STONE2}" d="M236 410h58v18h-58z"/>'
    s+=f'<path fill="#FBE9A6" d="M296 388h92v40h-92z"/><path fill="{LIGHT}" d="M288 380h108l-8 10H296z"/><path fill="{PALE}" d="M236 454h240v20H236z"/>'
    s+=f'<path fill="{STONE}" d="M327 382v-28h28v28zM321 357l20-18 20 18z"/><path fill="{SKY}" d="M335 382v-15a6 6 0 0 1 12 0v15z"/><path stroke="{STONE}" stroke-width="2.5" d="M341 340v-17M335 329h12"/>'
    # puerta de la muralla
    s+=f'<path fill="{PALE}" d="M524 {base}V520a64 62 0 0 1 128 0v{base-520}z"/><path fill="{DEEP}" d="M534 {base}V521a54 52 0 0 1 108 0v{base-521}z"/>'
    # ventanal corrido derecha
    s+=f'<path fill="{PALE}" d="M708 462h252v30H708z"/><path fill="{DEEP}" d="M718 466h112v22H718zM842 466h112v22H842z"/>'
    # arcos
    def arcade(x): 
        a=f'<path fill="{PALE}" d="{arch(x,82,544,base,0)}{arch(x+74,82,536,base,0)}{arch(x+148,82,544,base,0)}"/>'
        return a+f'<path fill="{DEEP}" d="{arch(x+10,60,556,base-12,0)}{arch(x+84,62,548,base,0)}{arch(x+160,60,556,base-12,0)}"/>'
    s+=arcade(716)
    s+=arcade(236)
    # torre
    s+=f'<path fill="{STONE}" d="M40 {base}V282h196v{base-282}z"/>'
    s+=f'<path fill="{LIGHT}" d="M98 300v-42l8-10 8 10v14h10v-14l8-10 8 10v14h10v-14l8-10 8 10v42zM184 284v-18l9-11 9 11v18zM218 300v-32l8-11 9 11 9-11 10 11v32z"/>'
    s+=f'<path fill="{PALE}" d="M98 306h9v8h-9zM98 317h9v7h-9zM118 306h9v8h-9zM118 317h9v7h-9zM137 306h9v8h-9zM137 317h9v7h-9zM156 306h9v8h-9zM156 317h9v7h-9zM236 305h18v5h-18zM236 313h13v5h-13zM236 321h8v5h-8z"/>'
    s+=f'<path fill="{LIGHT}" d="M158 504h62v12h-62z"/><path fill="{PALE}" d="M180 504v-22a16 17 0 0 1 32 0v22z"/><path fill="{DEEP}" d="M186 504v-20a10 11 0 0 1 20 0v20z"/>'
    s+=f'<path fill="{DEEP}" opacity=".55" d="M120 372h10v34h-10zM120 440h10v34h-10z"/>'
    return s

def dog(tx=0,ty=0,sc=1,paws=True):
    C='#FBEBD2';B='#7A4A20';N='#3A2414'
    s=f'<g transform="translate({tx} {ty}) scale({sc})">'
    # base local: borde en y=0, cabeza hacia arriba; ancho ~230
    s+=f'<path fill="{C}" d="M-72 2c-6-30 4-50 20-60H52c16 10 26 30 20 60z"/>'
    s+=f'<path fill="{C}" d="M0-196c62 0 94 40 94 92 0 60-38 98-94 98s-94-38-94-98c0-52 32-92 94-92z"/>'
    s+=f'<path fill="{B}" d="M4-196c60 1 90 41 90 92 0 12-2 22-5 32-12 9-34 12-52-2-20-16-30-60-33-122z"/>'
    s+=f'<path fill="{B}" d="M-58-182c-34-8-66 8-72 46-5 32-1 70 16 92 10 12 26 6 30-10 8-34 6-84 26-128z"/>'
    s+=f'<path fill="#5E3614" d="M58-182c34-8 66 8 72 46 5 32 1 70-16 92-10 12-26 6-30-10-8-34-6-84-26-128z"/>'
    s+=f'<path fill="#fff" d="M0-84c34 0 54 20 54 44S32-4 0-4s-54-12-54-36 20-44 54-44z"/>'
    s+=f'<circle cx="-40" cy="-104" r="15" fill="{N}"/><circle cx="40" cy="-104" r="15" fill="{N}"/><circle cx="-35" cy="-110" r="5" fill="#fff"/><circle cx="45" cy="-110" r="5" fill="#fff"/>'
    s+=f'<path fill="#E58A9B" d="M-13-34h26v14a13 13 0 0 1-26 0z"/>'
    s+=f'<path fill="{N}" d="M0-82c14 0 23 6 23 15S8-50 0-50s-23-8-23-17 9-15 23-15z"/><path fill="none" stroke="{N}" stroke-width="5.5" stroke-linecap="round" d="M0-52v14M0-38c-4 10-24 11-30 0M0-38c4 10 24 11 30 0"/>'
    if paws: s+=paw(-58,0,C,N)+paw(58,0,C,N)
    return s+'</g>'
def paw(x,y,c,n):
    return f'<path fill="{c}" stroke="{n}" stroke-opacity=".28" stroke-width="3" d="M{x-27} {y-6}a27 25 0 0 1 54 0v13a16 16 0 0 1-16 16h-22a16 16 0 0 1-16-16z"/><path fill="none" stroke="{n}" stroke-width="4.5" stroke-linecap="round" d="M{x-8} {y+6}v14M{x+8} {y+6}v14"/>'
def cat(tx=0,ty=0,sc=1,paws=True):
    G='#59636E';D='#3D454E';N='#262B31'
    s=f'<g transform="translate({tx} {ty}) scale({sc})">'
    s+=f'<path fill="{G}" d="M-70 2v-40h140v40z"/>'
    s+=f'<path fill="{G}" d="M-86-96l-10-82c-1-9 8-13 15-7l48 38zM86-96l10-82c1-9-8-13-15-7l-48 38z"/>'
    s+=f'<path fill="#E9A7B6" d="M-74-118l-6-40 30 24zM74-118l6-40-30 24z"/>'
    s+=f'<path fill="{G}" d="M0-158c60 0 94 32 94 78C94-30 56-4 0-4s-94-26-94-76c0-46 34-78 94-78z"/>'
    s+=f'<path fill="{D}" d="M-8-158h16l-3 38a5 5 0 0 1-10 0zM-36-153l15-4 6 29a5 5 0 0 1-9 3zM36-153l-15-4-6 29a5 5 0 0 0 9 3z"/>'
    s+=f'<path fill="#fff" d="M0-62c12-8 46-2 46 24C46-14 24-4 0-4s-46-10-46-34c0-26 34-32 46-24z"/>'
    s+=f'<ellipse cx="-40" cy="-84" rx="18" ry="17" fill="#F4D35E"/><ellipse cx="40" cy="-84" rx="18" ry="17" fill="#F4D35E"/><ellipse cx="-39" cy="-84" rx="8" ry="14" fill="{N}"/><ellipse cx="39" cy="-84" rx="8" ry="14" fill="{N}"/><circle cx="-35" cy="-90" r="4" fill="#fff"/><circle cx="43" cy="-90" r="4" fill="#fff"/>'
    s+=f'<path fill="#E58A9B" d="M-11-58h22c3 0 4 3 2 6L3-42a4 4 0 0 1-6 0l-10-10c-2-3-1-6 2-6z"/><path fill="none" stroke="{N}" stroke-width="4.5" stroke-linecap="round" d="M0-40v7M0-33c-3 9-18 9-23 1M0-33c3 9 18 9 23 1"/>'
    s+=f'<path fill="none" stroke="#fff" stroke-width="3.6" stroke-linecap="round" d="M-58-44l-44-8M-58-34l-44 4M58-44l44-8M58-34l44 4"/>'
    if paws: s+=paw(-50,0,'#6C7782',N)+paw(50,0,'#6C7782',N)
    return s+'</g>'
def bird(tx=0,ty=0,sc=1):
    s=f'<g transform="translate({tx} {ty}) scale({sc})">'
    s+='<path fill="#2E7FA8" d="M-30-4c-22-8-40-2-52 14 18 6 36 6 54-2z"/>'
    s+='<path fill="#7CC4E4" d="M6-112c34 0 50 24 50 56C56-16 34 14 0 14s-48-24-46-54c2-38 18-72 52-72z"/>'
    s+='<path fill="#FFD95A" d="M10-124c30 0 50 22 50 48 0 18-10 30-30 32C2-42-22-52-22-80c0-26 12-44 32-44z"/>'
    s+='<path fill="#2E7FA8" d="M-44-50c20-4 40 4 44 24 4 22-14 36-34 34-12-14-14-36-10-58z"/>'
    s+='<path fill="#FFD95A" d="M6-120c-6-16-2-26 8-34 0 10 4 14 12 16-2 8-8 14-20 18z"/>'
    s+='<circle cx="24" cy="-86" r="9" fill="#262B31"/><circle cx="27" cy="-89" r="3" fill="#fff"/>'
    s+='<path fill="#E8793A" d="M50-92c18-2 28 8 24 24-10 2-22-2-28-10z"/><circle cx="14" cy="-68" r="7" fill="#F39A6B" opacity=".75"/>'
    return s+'</g>'
def full(name='Patitas a Casa',sub='Cáceres',bg=True):
    base=612
    t1,w=text(name,500,748,118,INK); t2,_=text(sub,500,838,66,RING,track=6)
    return f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000" role="img" aria-label="{name} · {sub}"><defs><clipPath id="c"><circle cx="500" cy="500" r="468"/></clipPath></defs>
<circle cx="500" cy="500" r="480" fill="#fff"/><g clip-path="url(#c)">{scene(base)}{bird(505,492,.86)}{cat(628,base,.9)}{dog(388,base,.92)}</g>
{t1}{t2}<circle cx="500" cy="500" r="470" fill="none" stroke="{RING}" stroke-width="20"/></svg>'''
if __name__=='__main__':
    open('logo.svg','w').write(full())
