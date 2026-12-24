import sys; sys.path.insert(0,'.'); from lib import *
def armchair(m,wood,x=0,y=0,rz=0,w=.86,seats=1):
    objs=[]; n=len(bpy.data.objects); W=w*seats+.0
    before=set(bpy.data.objects)
    box((0,0,.30),(W+.30,.84,.16),m,.07,.004)                       # base
    for i in range(seats): box((-W/2+w/2+i*w,-.05,.455),(w-.012,.76,.19),m,.075,.035)  # seat cushions
    for i in range(seats): box((-W/2+w/2+i*w,.30,.74),(w-.012,.22,.50),m,.09,.035,(math.radians(-10),0,0))
    box((0,.40,.56),(W+.30,.13,.60),m,.062,.006)
    for s in (-1,1): box((s*(W/2+.09),0,.46),(.19,.88,.44),m,.09,.012)
    for sx in (-1,1):
        for sy in (-1,1): cyl((sx*(W/2+.03),sy*.33,.11),.013,.23,wood,(sy*.10,sx*.10,0),r2=.024)
    e=bpy.data.objects.new('e',None); bpy.context.collection.objects.link(e)
    for o in set(bpy.data.objects)-before-{e}: o.parent=e
    e.location=(x,y,0); e.rotation_euler=(0,0,rz); return e
def lamp(x,y,metal,glass,h=1.55):
    cyl((x,y,.012),.14,.024,metal); cyl((x,y,h/2),.008,h,metal)
    bpy.ops.mesh.primitive_uv_sphere_add(segments=96,ring_count=48,radius=.15,location=(x,y,h+.13)); fin(bpy.context.object,glass)
def table(x,y,m,r=.24,h=.42):
    cyl((x,y,h),r,.03,m,bev=.012)
    for i in range(28):
        a=i/28*2*math.pi; cyl((x+.115*math.cos(a),y+.115*math.sin(a),h/2),.0135,h,m,seg=20,bev=0)
    cyl((x,y,.012),.17,.024,m,bev=.008)
