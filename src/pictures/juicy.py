"""Cut-out 3D parts for the live sample sites (transparent PNG): python juicy.py <part> <scale> [font.ttf]"""
from lib import *
import random,os
name=sys.argv[1]; q=float(sys.argv[2])
def go(w,h,spp=64,strength=.45):
    s=reset(round(w*q),round(h*q),spp,bg=(1,1,1),strength=strength); s.render.film_transparent=True; s.render.image_settings.color_mode='RGBA'; s.view_settings.view_transform='Standard'; s.view_settings.look='None'; s.view_settings.exposure=0; return s
def lights(p=.3):
    area((-4,-5,6),(0,0,0),3,900*p,(1,.96,.9)); area((5,-4,3),(0,0,0),3,350*p,(.9,.95,1)); area((0,5,5),(0,0,0),4,700*p)
def ball(loc,r,m,sc=(1,1,1),rot=(0,0,0)):
    bpy.ops.mesh.primitive_uv_sphere_add(segments=32,ring_count=16,radius=r,location=loc,rotation=rot); o=bpy.context.object; o.scale=sc; return fin(o,m)
def grid(fn,nr,na,m,thick):
    v=[];f=[]
    for i in range(nr):
        for j in range(na): v.append(fn(i/(nr-1),2*math.pi*j/na))
    for i in range(nr-1):
        for j in range(na): f.append((i*na+j,(i+1)*na+j,(i+1)*na+(j+1)%na,i*na+(j+1)%na))
    me=bpy.data.meshes.new('g'); me.from_pydata(v,[],f); me.update(); o=bpy.data.objects.new('g',me); bpy.context.collection.objects.link(o)
    s=o.modifiers.new('s','SOLIDIFY'); s.thickness=thick; o.modifiers.new('u','SUBSURF').render_levels=1; return fin(o,m)
bun=lambda: mat('bun','#d9822b',.38,coat=.35,sss=.12,bump=('n',9,.12))
random.seed(4)
if name in('b1','b2','b3','b4','b5','b6'):
    go(1000,780); lights()
    if name=='b1': # top bun
        lathe([(0,.62),(.35,.6),(.68,.48),(.93,.26),(1.02,.08),(.98,-.03),(.88,-.07),(0,-.07)],bun())
        se=mat('se','#ffe9b8',.45)
        for i in range(120):
            a=random.random()*6.283; r=.92*math.sqrt(random.random()); z=.63*math.sqrt(max(0,1-(r/1.03)**2.3))
            n=Vector((r*math.cos(a)*.75,r*math.sin(a)*.75,.9)).normalized(); o=ball((r*math.cos(a),r*math.sin(a),z+.005),.042,se,(1,.62,.4)); o.rotation_mode='QUATERNION'; o.rotation_quaternion=n.to_track_quat('Z','Y')@Vector((1,0,0)).rotation_difference(Vector((math.cos(i),math.sin(i),0)))
    if name=='b2': # lettuce
        grid(lambda t,a:((.15+1.02*t)*math.cos(a)*(1+.04*math.sin(5*a)),(.15+1.02*t)*math.sin(a)*(1+.04*math.sin(5*a)),t**5*(.07*math.sin(21*a)+.045*math.sin(34*a+1)+.03*math.sin(9*a))-.09*t**3),22,420,mat('le','#5fc21a',.4,sss=.2,coat=.3,bump=('n',14,.35)),.02)
    if name=='b3': # tomato
        m=mat('to','#e8200f',.16,coat=.9,sss=.15)
        for x,y in((-.48,-.32),(.48,-.3),(0,.45)): cyl((x,y,0),.52,.13,m,bev=.03)
    if name=='b4': # cheese
        me=52;v=[];f=[]
        for i in range(me):
            for j in range(me):
                x=(i/(me-1)-.5)*1.95;y=(j/(me-1)-.5)*1.95;c,s=math.cos(.62),math.sin(.62);d=max(0,math.hypot(x,y)-.93); v.append((x*c-y*s,x*s+y*c,-1.05*d**1.25))
        for i in range(me-1):
            for j in range(me-1): f.append((i*me+j,(i+1)*me+j,(i+1)*me+j+1,i*me+j+1))
        a=bpy.data.meshes.new('c'); a.from_pydata(v,[],f); a.update(); o=bpy.data.objects.new('c',a); bpy.context.collection.objects.link(o); o.modifiers.new('s','SOLIDIFY').thickness=.055; fin(o,mat('ch','#ffab00',.28,coat=.5,sss=.25))
    if name=='b5': # patty
        m=mat('pa','#5e2a12',.62,coat=.12,bump=('n',16,1)); grid(lambda t,a:(lambda k,r:(r*math.cos(a)*(1+.018*math.sin(9*a)+.012*math.sin(23*a)),r*math.sin(a)*(1+.018*math.sin(9*a)),k))(.15*math.cos(math.pi*t),1.03*min(1,math.sin(math.pi*t)**.35) if 0<t<1 else .001),24,200,m,.001)
    if name=='b6': lathe([(0,.17),(.9,.17),(1,.1),(1.02,-.03),(.95,-.17),(.8,-.21),(0,-.21)],bun())
    cam((0,-9.6,2.9),(0,0,.12),118)
elif name in('wheel','disc'):
    go(1000,1000,80); area((-3,-6,4),(0,0,0),3,300); area((4,-5,-1),(0,0,0),2,110,(.85,.92,1)); area((0,-7,0),(0,0,0),5,50)
    R=(math.pi/2,0,0)
    if name=='wheel':
        t=lathe([(.80,-.28),(.86,-.33),(1.04,-.36),(1.19,-.32),(1.26,-.2),(1.26,.2),(1.19,.3),(.8,.3)],mat('ty','#161618',.55,bump=('n',60,.1)),sub=2); t.rotation_euler=R
        k=mat('tr','#101012',.7)
        for i in range(64):
            a=6.2832*i/64; box((1.262*math.sin(a),-.1,1.262*math.cos(a)),(.075,.36,.05),k,.012,rot=(0,a,0))
        al=mat('al','#dfe3e8',.16,metal=1,coat=.4); dk=mat('dk','#26282c',.3,metal=1)
        o=lathe([(.83,-.3),(.8,-.33),(.76,-.3),(.74,-.2),(.73,.25),(.8,.27)],al); o.rotation_euler=R
        for i in range(5):
            for s in(-1,1):
                a=6.2832*i/5+s*.13; b=box((.44*math.sin(a),-.24,.44*math.cos(a)),(.095,.1,.64),al,.03,rot=(0,a-s*.12,0))
        cyl((0,-.25,0),.2,.14,al,R,bev=.03); cyl((0,-.33,0),.1,.03,dk,R)
        for i in range(5): a=6.2832*(i+.5)/5; cyl((.145*math.sin(a),-.33,.145*math.cos(a)),.022,.04,dk,R,seg=6)
    else:
        st=mat('st','#9aa0a6',.32,metal=1); cyl((0,0,0),.62,.05,st,R)
        for i in range(48):
            a=6.2832*i/48; cyl((( .4+.13*(i%2))*math.sin(a),-.03,(.4+.13*(i%2))*math.cos(a)),.017,.02,mat('h','#111111',.9),R,bev=0,seg=16)
        cyl((0,-.02,0),.26,.1,mat('hb','#33363a',.5,metal=1),R); box((.47,-.06,.1),(.26,.16,.5),mat('ca','#ff2a12',.22,coat=.9),.05,rot=(0,.2,0))
    cam((0,-12,0),(0,0,0),50); c=bpy.context.scene.camera.data; c.type='ORTHO'; c.ortho_scale=2.75
elif name=='dumb':
    go(1300,800,80); lights(); area((0,-6,-2),(0,0,0),3,50)
    rb=mat('rb','#141416',.42,coat=.25,bump=('n',90,.12)); y=mat('ye','#ffe600',.3,coat=.6); cr=mat('cr','#e6e9ed',.14,metal=1); R=(0,math.pi/2,0)
    for s in(-1,1):
        cyl((s*1.25,0,0),.82,.62,rb,R,seg=6,bev=.13); cyl((s*1.57,0,0),.5,.05,y,R,bev=.015); cyl((s*1.6,0,0),.2,.05,cr,R,bev=.02); cyl((s*.9,0,0),.3,.12,cr,R,bev=.03)
    cyl((0,0,0),.155,1.8,cr,R)
    for i in range(34): cyl((-.6+i*.0364,0,0),.165,.014,cr,R,bev=.004)
    e=bpy.data.objects.new('e',None); bpy.context.collection.objects.link(e)
    for o in list(bpy.context.scene.objects):
        if o.type=='MESH': o.parent=e
    e.rotation_euler=(.35,-.42,.55); cam((0,-12,2),(0,0,0),92)
elif name=='tooth':
    go(900,1000,80,.6); lights(.26)
    mb=bpy.data.metaballs.new('m'); mb.resolution=.06; mb.render_resolution=.035; o=bpy.data.objects.new('m',mb); bpy.context.collection.objects.link(o)
    def b(x,y,z,r,s=(1,1,1)):
        e=mb.elements.new(type='ELLIPSOID'); e.co=(x,y,z); e.radius=r; e.size_x,e.size_y,e.size_z=s
    for x in(-.42,.42):
        for y in(-.32,.32): b(x,y,.45,.78,(.8,.75,.85))
    b(0,0,.05,1.05,(1,.8,.75))
    for x in(-.42,.42):
        for i in range(5): b(x*(1+.06*i),0,-.35-.24*i,.62-.075*i,(.75,.8,1))
    mb.materials.append(mat('en','#ffffff',.12,coat=1,sss=.3)); mb.threshold=.5
    cam((1.5,-9,1.6),(0,0,-.12),88)
elif name[0]=='l': # inflated letters
    ch,col={'l1':('A','#ffd400'),'l2':('B','#ff3d8b'),'l3':('5','#2b6bff'),'l4':('+','#19c37d')}[name]
    go(700,700,64); lights()
    c=bpy.data.curves.new('t','FONT'); c.font=bpy.data.fonts.load(sys.argv[3]); c.body=ch; c.size=2; c.extrude=.2; c.bevel_depth=.065; c.bevel_resolution=10; c.resolution_u=24; c.offset=-.03; c.align_x='CENTER'; c.align_y='CENTER'
    o=bpy.data.objects.new('t',c); bpy.context.collection.objects.link(o); c.materials.append(mat('l',col,.16,coat=1)); o.rotation_euler=(1.5708-.12,.1,{'l1':.35,'l2':-.3,'l3':.3,'l4':-.4}[name]); cam((0,-9,1.4),(0,0,0),105)
render(os.path.abspath(f'out/{name}.png'))
