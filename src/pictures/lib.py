import bpy,math,sys
from mathutils import Vector
def reset(w,h,spp,bg=(.8,.8,.82),strength=.35):
    bpy.ops.wm.read_factory_settings(use_empty=True); s=bpy.context.scene
    s.render.engine='CYCLES'; s.cycles.device='CPU'; s.cycles.samples=spp; s.cycles.use_denoising=True; s.cycles.denoiser='OPENIMAGEDENOISE'
    s.render.resolution_x=w; s.render.resolution_y=h; s.view_settings.view_transform='AgX'; s.view_settings.look='AgX - Medium High Contrast'
    wd=bpy.data.worlds.new('w'); s.world=wd; wd.use_nodes=True; b=wd.node_tree.nodes.get('Background') or wd.node_tree.nodes.new('ShaderNodeBackground')
    b.inputs[0].default_value=(*bg,1); b.inputs[1].default_value=strength
    if not wd.node_tree.nodes.get('World Output'):
        o=wd.node_tree.nodes.new('ShaderNodeOutputWorld'); wd.node_tree.links.new(b.outputs[0],o.inputs[0])
    return s
def hexc(h):
    c=[int(h[i:i+2],16)/255 for i in (1,3,5)]; return tuple(x/12.92 if x<=.04045 else ((x+.055)/1.055)**2.4 for x in c)
def mat(name,col,rough=.5,sheen=0,metal=0,trans=0,coat=0,bump=None,ior=1.45,sss=0):
    m=bpy.data.materials.new(name); m.use_nodes=True; nt=m.node_tree; p=nt.nodes.get('Principled BSDF')
    if isinstance(col,str): col=hexc(col)
    p.inputs['Base Color'].default_value=(*col,1); p.inputs['Roughness'].default_value=rough; p.inputs['Metallic'].default_value=metal; p.inputs['IOR'].default_value=ior
    p.inputs['Transmission Weight'].default_value=trans; p.inputs['Coat Weight'].default_value=coat; p.inputs['Sheen Weight'].default_value=sheen; p.inputs['Subsurface Weight'].default_value=sss
    if bump:
        kind,scale,st=bump; t=nt.nodes.new('ShaderNodeTexNoise'); t.inputs['Scale'].default_value=scale; t.inputs['Detail'].default_value=8
        c=nt.nodes.new('ShaderNodeTexCoord'); mp=nt.nodes.new('ShaderNodeMapping'); nt.links.new(c.outputs['Object'],mp.inputs[0]); nt.links.new(mp.outputs[0],t.inputs['Vector'])
        if kind=='wood':
            mp.inputs['Scale'].default_value=(1,1,.06); r=nt.nodes.new('ShaderNodeValToRGB'); r.color_ramp.elements[0].color=(*[x*.45 for x in col],1); r.color_ramp.elements[1].color=(*[min(1,x*1.35) for x in col],1); r.color_ramp.elements[0].position=.35; r.color_ramp.elements[1].position=.65
            nt.links.new(t.outputs[0],r.inputs[0]); nt.links.new(r.outputs[0],p.inputs['Base Color'])
        b=nt.nodes.new('ShaderNodeBump'); b.inputs['Strength'].default_value=st; b.inputs['Distance'].default_value=.01; nt.links.new(t.outputs[0],b.inputs['Height']); nt.links.new(b.outputs[0],p.inputs['Normal'])
    return m
def fin(o,m,smooth=True):
    if m: o.data.materials.append(m)
    if smooth:
        for f in o.data.polygons: f.use_smooth=True
    return o
def box(loc,size,m,r=.05,puff=0,rot=(0,0,0)):
    """rounded box; puff>0 swells it like a cushion"""
    bpy.ops.mesh.primitive_cube_add(size=1,location=loc,rotation=rot); o=bpy.context.object; o.scale=size; bpy.ops.object.transform_apply(location=False,rotation=False,scale=True)
    b=o.modifiers.new('b','BEVEL'); b.width=r; b.segments=6; b.limit_method='NONE'
    if puff:
        bpy.ops.object.mode_set(mode='EDIT'); bpy.ops.mesh.subdivide(number_cuts=14); bpy.ops.object.mode_set(mode='OBJECT'); o.modifiers.clear()
        sx,sy,sz=[x/2 for x in size]
        for v in o.data.vertices:
            x,y,z=v.co; k=[x/sx,y/sy,z/sz]
            # superellipsoid-ish rounding plus swelling
            d=Vector((max(abs(x)-(sx-r),0),max(abs(y)-(sy-r),0),max(abs(z)-(sz-r),0))); L=d.length
            if L>0:
                q=d*(r/max(L,r) if L>r else 1); 
                x=math.copysign(min(abs(x),sx-r)+q.x,x); y=math.copysign(min(abs(y),sy-r)+q.y,y); z=math.copysign(min(abs(z),sz-r)+q.z,z)
            f=lambda a:max(0,1-a*a)
            x+=math.copysign(puff*.6*f(k[1])*f(k[2]),x)*(abs(k[0])>.98); y+=math.copysign(puff*.6*f(k[0])*f(k[2]),y)*(abs(k[1])>.98); z+=math.copysign(puff*f(k[0])*f(k[1]),z)*(abs(k[2])>.98)
            v.co=(x,y,z)
        sub=o.modifiers.new('s','SUBSURF'); sub.levels=2; sub.render_levels=2
    return fin(o,m)
def cyl(loc,r,h,m,rot=(0,0,0),r2=None,seg=96,bev=.004):
    bpy.ops.mesh.primitive_cone_add(vertices=seg,radius1=r,radius2=r if r2 is None else r2,depth=h,location=loc,rotation=rot); o=bpy.context.object
    if bev: b=o.modifiers.new('b','BEVEL'); b.width=bev; b.segments=4; b.limit_method='ANGLE'
    fin(o,m); 
    w=o.modifiers.new('w','WEIGHTED_NORMAL'); return o
def lathe(pts,m,loc=(0,0,0),seg=160,sub=2):
    me=bpy.data.meshes.new('l'); v=[];f=[];n=len(pts)
    for i in range(seg):
        a=2*math.pi*i/seg
        for r,z in pts: v.append((r*math.cos(a),r*math.sin(a),z))
    for i in range(seg):
        for j in range(n-1): f.append((i*n+j,((i+1)%seg)*n+j,((i+1)%seg)*n+j+1,i*n+j+1))
    me.from_pydata(v,[],f); me.update(); o=bpy.data.objects.new('l',me); bpy.context.collection.objects.link(o); o.location=loc
    bpy.context.view_layer.objects.active=o; o.modifiers.new('m','WELD'); s=o.modifiers.new('s','SUBSURF'); s.levels=sub; s.render_levels=sub
    return fin(o,m)
def tube(pts,r,m,cyclic=False):
    c=bpy.data.curves.new('c','CURVE'); c.dimensions='3D'; c.bevel_depth=r; c.bevel_resolution=8; c.resolution_u=24; s=c.splines.new('BEZIER'); s.bezier_points.add(len(pts)-1)
    for b,p in zip(s.bezier_points,pts): b.co=p; b.handle_left_type=b.handle_right_type='AUTO'
    s.use_cyclic_u=cyclic; o=bpy.data.objects.new('t',c); bpy.context.collection.objects.link(o); c.materials.append(m); return o
def room(wall,floor,y=2.2,rough=.75):
    a=mat('wall',wall,rough,bump=('n',90,.06)); b=mat('floor',floor,rough)
    bpy.ops.mesh.primitive_plane_add(size=40,location=(0,0,0)); fin(bpy.context.object,b,False)
    bpy.ops.mesh.primitive_plane_add(size=40,location=(0,y,0),rotation=(math.pi/2,0,0)); fin(bpy.context.object,a,False)
def area(loc,target,size,power,col=(1,1,1),sy=None):
    l=bpy.data.lights.new('a','AREA'); l.energy=power; l.size=size; l.color=col
    if sy: l.shape='RECTANGLE'; l.size_y=sy
    o=bpy.data.objects.new('a',l); bpy.context.collection.objects.link(o); o.location=loc; o.rotation_euler=(Vector(target)-Vector(loc)).to_track_quat('-Z','Y').to_euler(); return o
def sun(loc,target,power,angle=.6,col=(1,.95,.88)):
    l=bpy.data.lights.new('s','SUN'); l.energy=power; l.angle=math.radians(angle); l.color=col; o=bpy.data.objects.new('s',l); bpy.context.collection.objects.link(o); o.rotation_euler=(Vector(target)-Vector(loc)).to_track_quat('-Z','Y').to_euler()
def cam(loc,target,lens=60,fstop=None):
    c=bpy.data.cameras.new('c'); c.lens=lens; o=bpy.data.objects.new('c',c); bpy.context.collection.objects.link(o); o.location=loc; o.rotation_euler=(Vector(target)-Vector(loc)).to_track_quat('-Z','Y').to_euler(); bpy.context.scene.camera=o
    if False: c.dof.use_dof=True; c.dof.focus_distance=(Vector(target)-Vector(loc)).length; c.dof.aperture_fstop=fstop
def render(p): bpy.context.scene.render.filepath=p; bpy.ops.render.render(write_still=True)
def window(loc,target,dist=3.4,w=1.15,h=1.7,bars=(1,2),tilt=0):
    """blocker with panes between the sun and the scene: window light on the wall"""
    d=(Vector(loc)-Vector(target)).normalized(); q=d.to_track_quat('Z','Y'); c=Vector(target)+d*dist; m=mat('blk',(.02,.02,.02),1)
    def p(x,y,sx,sy):
        bpy.ops.mesh.primitive_cube_add(size=1); o=bpy.context.object; o.scale=(sx,sy,.02); o.rotation_mode='QUATERNION'; o.rotation_quaternion=q; o.location=c+q@Vector((x,y,0)); o.data.materials.append(m); o.visible_camera=False; o.visible_diffuse=False; o.visible_glossy=False
    B=6
    p(-(w/2+B/2),0,B,B*2); p(w/2+B/2,0,B,B*2); p(0,h/2+B/2,w,B); p(0,-(h/2+B/2),w,B)
    for i in range(1,bars[0]+1): p(-w/2+w*i/(bars[0]+1),0,.045,h)
    for i in range(1,bars[1]+1): p(0,-h/2+h*i/(bars[1]+1),w,.045)
