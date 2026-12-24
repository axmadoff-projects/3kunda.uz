from chair import *
name=sys.argv[1]; q=float(sys.argv[2])
def go(w,h,spp,**k): return reset(round(w*q),round(h*q),int(spp*.42),**k)
velvet=lambda c='#5e0f22': mat('velvet',c,.72,sheen=.22,bump=('n',240,.2))
walnut=lambda: mat('wood','#4a2a1a',.38,bump=('wood',18,.15))
def glow():
    g=mat('gl','#fff4e4',.35); p=g.node_tree.nodes['Principled BSDF']; p.inputs['Emission Color'].default_value=(1,.86,.68,1); p.inputs['Emission Strength'].default_value=1.5; return g
steel=lambda: mat('st','#1c1c1e',.35,metal=1)
S0,T0=(-3,-3.0,2.7),(.1,.9,.75)
def light(p=4.2,**k): sun(S0,T0,p,1.0); window(S0,T0,**k); area((-2.6,-2.6,2.8),(0,0,.5),2.4,42); area((3,-2.4,1.8),(0,0,.5),2.2,16,(.86,.92,1))
if name=='chair':
    go(1800,1150,110,strength=.4); room('#d6d3d4','#c6c2c2',1.05)
    armchair(velvet(),walnut(),.62,.1,math.radians(-22)); lamp(-.32,.55,steel(),glow(),1.42); 
    pass
    light(5,w=1.9,h=1.5,bars=(2,1)); cam((-.1,-5.6,1.2),(-.12,0,.78),62)
elif name=='sofa':
    go(720,720,90,strength=.45); room('#d6d3d4','#c6c2c2',1.2); armchair(velvet('#2c3a33'),walnut(),0,.1,math.radians(-14),seats=2); light(3.4,w=2.4,h=1.6,bars=(2,1)); cam((0,-6.2,1.25),(0,0,.55),84)
elif name=='lamp':
    go(720,720,90,strength=.32); room('#c9c4c6','#bbb6b6',.8); cyl((0,0,.4),.42,.8,mat('pl','#ddd8d8',.6)); 
    cyl((0,0,.82),.11,.03,steel()); cyl((0,0,.95),.012,.26,steel()); bpy.ops.mesh.primitive_uv_sphere_add(segments=96,ring_count=48,radius=.17,location=(0,0,1.2)); fin(bpy.context.object,glow()); light(2.4,w=1.5,h=1.5); cam((0,-4.6,1.35),(0,0,1.02),85)
elif name=='table':
    go(720,720,90,strength=.45); room('#d6d3d4','#c6c2c2',1.0); table(0,0,walnut(),.36,.46)
    lathe([(0,.475),(.05,.475),(.075,.51),(.075,.58),(.05,.66),(.026,.7),(.024,.75),(.036,.78),(.032,.78),(.02,.75),(.022,.7),(0,.49)],mat('vase','#efeae6',.5),(-.06,.04,0)); light(3.8,w=1.8,h=1.5); cam((.2,-3.7,1.2),(.05,0,.42),92)
elif name=='coffee':
    go(1500,1150,120,strength=.35); st=mat('stone','#ee5a1c',.5,bump=('n',30,.1)); wl=mat('w','#ff7a2c',.8,bump=('n',60,.06))
    bpy.ops.mesh.primitive_plane_add(size=30); fin(bpy.context.object,st,False); bpy.ops.mesh.primitive_plane_add(size=30,location=(0,.75,0),rotation=(math.pi/2,0,0)); fin(bpy.context.object,wl,False)
    cer=mat('cer','#0b6b4b',.16,coat=.7); cr=mat('cr','#f3eee6',.2,coat=.5)
    def cup(x,y,m,s=1,rot=0):
        lathe([(r*s,z*s) for r,z in [(0,.012),(.10,.012),(.155,.022),(.17,.032),(.165,.036),(.10,.024),(0,.022)]],m,(x,y,0))
        lathe([(r*s,z*s) for r,z in [(0,.03),(.045,.03),(.05,.036),(.075,.07),(.092,.12),(.097,.165),(.091,.165),(.085,.12),(.068,.075),(.04,.045),(0,.043)]],m,(x,y,0))
        lathe([(0,.146*s),(.05*s,.146*s),(.0885*s,.146*s)],mat('kofe','#2a1206',.12,coat=.4),(x,y,0)); lathe([(0,.1468*s),(.03*s,.1468*s),(.066*s,.1465*s),(.07*s,.1460*s)],mat('crema','#c79465',.4),(x-.008,y+.004,0))
        a=rot; t=tube([(.085*s,0,.135*s),(.135*s,0,.135*s),(.14*s,0,.085*s),(.07*s,0,.065*s)],.0085*s,m); t.location=(x,y,0); t.rotation_euler=(0,0,a)
    cup(.22,-.05,cer,1.05,math.radians(-20)); cup(-.2,.24,cr,.95,math.radians(200))
    # sugar crescents
    pl=mat('pl','#efe8de',.3,coat=.3); lathe([(0,.012),(.12,.012),(.2,.028),(.21,.036),(.205,.04),(.12,.022),(0,.02)],pl,(-.36,-.12,0))
    ck=mat('ck','#b9793c',.75,bump=('n',70,.9))
    for i,(x,y,z) in enumerate([(-.41,-.13,.026),(-.31,-.11,.026),(-.355,-.10,.05)]): lathe([(0,0),(.05,0),(.062,.008),(.06,.018),(.045,.025),(0,.026)],ck,(x,y,z))
    sun((-2.6,-.7,1.7),(.05,.12,0),4.6,1.2,(1,.92,.82)); window((-2.6,-.7,1.7),(.05,.12,.05),dist=2,w=1.15,h=.62,bars=(2,0)); area((-1.5,-1.5,1.6),(0,0,0),1.4,16); area((2,-1,1.2),(0,0,0),1.2,6,(.86,.92,1))
    cam((.12,-1.9,.8),(-.04,.04,.235),56,5.6)
elif name=='care':
    go(1500,1150,120,strength=.5); pk=mat('w','#ff8fa3',.7,bump=('n',60,.04)); 
    bpy.ops.mesh.primitive_plane_add(size=30); fin(bpy.context.object,pk,False); bpy.ops.mesh.primitive_plane_add(size=30,location=(0,.8,0),rotation=(math.pi/2,0,0)); fin(bpy.context.object,pk,False)
    st=mat('sl','#ff6f8a',.6); cyl((.1,.12,.05),.3,.1,st,bev=.006); cyl((-.33,-.02,.03),.17,.06,st,bev=.006)
    amb=mat('amb','#ffb27a',.04,trans=1,ior=1.45); wh=mat('wh','#f4f5f6',.3,coat=.4); chrome=mat('ch','#c9ccd0',.18,metal=1); navy=mat('nv','#d3123f',.25,coat=.5)
    def bottle(x,y,z,r,h,m,cap,ch=.09,cr=.55):
        lathe([(0,0),(r*.93,0),(r,.01),(r,h*.9),(r*.9,h),(r*cr,h+.012),(r*cr,h+.02),(0,h+.02)],m,(x,y,z)); cyl((x,y,z+h+.02+ch/2),r*cr*1.05,ch,cap,bev=.004)
    bottle(.02,.14,.1,.075,.3,amb,wh,.1); bottle(.22,.2,.1,.06,.42,wh,chrome,.07); cyl((.21,-.0,.1+.045),.085,.09,wh,bev=.008); cyl((.21,0,.1+.105),.088,.034,navy,bev=.006); bottle(-.33,-.02,.06,.062,.2,navy,chrome,.08)
    bpy.ops.mesh.primitive_uv_sphere_add(segments=64,ring_count=32,radius=.055,location=(-.1,-.22,.055)); fin(bpy.context.object,wh)
    sun((-2.6,-1.6,2.0),(0,.3,.2),4,1.2); window((-2.6,-1.6,2.0),(.05,.4,.3),dist=2.2,w=1.1,h=.9,bars=(1,1)); area((-1.4,-1.8,1.8),(0,0,.2),1.4,18); area((2,-1,1.2),(0,0,.1),1.2,8,(.9,.95,1))
    cam((-.05,-2.6,.72),(-.05,0,.25),62)
import os; s=bpy.context.scene; s.view_settings.exposure={'coffee':.75}.get(name,.6); render(os.path.abspath(f'out/{name}{"" if q>.5 else "-t"}.png'))
