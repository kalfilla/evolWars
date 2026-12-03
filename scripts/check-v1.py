#!/usr/bin/env python3
"""HTTP integration check against local v1 and PG*; removes its temporary records."""
import os
import re
import subprocess
import tempfile
import urllib.parse

def sql(s):
    return subprocess.check_output(['psql','-X','-v','ON_ERROR_STOP=1','-Atc',s],text=True).strip()
cookie=tempfile.NamedTemporaryFile()
def request(path,data=None):
    args=['curl','-fsS','-b',cookie.name,'-c',cookie.name,'http://localhost:8081/'+path]
    if data: args+=['--data',urllib.parse.urlencode(data)]
    body=subprocess.check_output(args).decode('cp1252')
    errors=re.findall(r'(?:Warning|Fatal error|Deprecated|Parse error|Notice).*?(?:<br|\n)',body)
    if errors: raise AssertionError((path,errors[:5]))
    print('OK',path)
    return body
user='v1' + os.urandom(4).hex()
try:
    sql(f'''INSERT INTO legacy_v1.ew_users ("user",pass,level,apodo,equipo) VALUES ('{user}',md5('temporary'),0,'Prueba','V1Test')''')
    request('')
    request('members.php')
    body=request('login.php',{'login':'Login','user':user,'pass':'wrong'})
    assert 'Datos incorrectos' in body
    body=request('login.php',{'login':'Login','user':user,'pass':'temporary'})
    assert 'Datos incorrectos' not in body
    for path in ['evolwars.php','cuenta.php','members.php?show='+user,'old_war.php','evolstats.php','addwar.php','adduser.php','deluser.php','delwar.php','alerts.php','confirm.php','addresult.php']:
        request(path)
    request('addwar.php',{'addwar':1,'tipo':'Oficial','dificultad':'Normal','date':'2099-01-02 20:00','extension':0,'rival':'Smoke','server':'localhost','mapa':'de_dust2','equipo':'V1Test','comentarios':'Prueba'})
    war=sql(f"SELECT id FROM legacy_v1.ew_war WHERE war_arranger='{user}' ORDER BY id DESC LIMIT 1")
    assert war
    ids=sql("SELECT id FROM legacy_v1.ew_war WHERE aceptado=0 AND fecha>=now() ORDER BY fecha").splitlines()
    request('confirm.php',{'confirm':1,'selector'+str(ids.index(war)):war})
    assert sql(f"SELECT aceptado FROM legacy_v1.ew_war WHERE id={war}")=='1'
    request('war.php?war='+war)
    request('war.php',{'addme':1,'war':war,'candidato':user,'estado':'Disponible'})
    assert sql(f"SELECT count(*) FROM legacy_v1.ew_convocados WHERE war={war}")=='1'
    request('addresult.php',{'addresult':1,'id':war,'ganadas':16,'perdidas':10})
    assert sql(f"SELECT squad FROM legacy_v1.ew_results WHERE id={war}")=='V1Test'
    request('addstats.php?warid='+war)
    request('addstats.php',{'addstats':1,'warid':war,'jugador':user,'frags':10,'frags2':11,'deaths':0,'deaths2':0})
    assert sql(f"SELECT frags FROM legacy_v1.ew_stats WHERE warid={war}")=='21'
    for path in ['warstats.php?id='+war,'evolstats.php','modif_partido.php?warid='+war,'confirm_delete.php?warid='+war]:request(path)
    request('members.php',{'edit':1,'user':user})
    request('alerts.php',{'add':1,'aviso':'Prueba temporal','prioridad':2})
    request('cuenta.php',dict(upuser=1,user_txt=user,password='ev0lution',level=0,apodo='Editado',nombre='Prueba',apellidos='',nacimiento='',localidad='',provincia='',email='',telefono='',web='',steamid='',equipo='V1Test',rango='',descripcion='',imagen=''))
    assert sql(f"SELECT apodo FROM legacy_v1.ew_users WHERE \"user\"='{user}'")=='Editado'
    request('confirm_delete.php',{'warid':war,'eliminar':1})
    assert sql(f"SELECT count(*) FROM legacy_v1.ew_results WHERE id={war}")=='0'
    request('delwar.php',{'delwar':1,'id':war,'fecha':''})
    assert sql(f"SELECT count(*) FROM legacy_v1.ew_war WHERE id={war}")=='0'
    request('logout.php')
    request('logout2.php')
finally:
    sql(f"DELETE FROM legacy_v1.ew_stats WHERE player='{user}'; DELETE FROM legacy_v1.ew_results WHERE id IN (SELECT id FROM legacy_v1.ew_war WHERE war_arranger='{user}'); DELETE FROM legacy_v1.ew_convocados WHERE war IN (SELECT id FROM legacy_v1.ew_war WHERE war_arranger='{user}'); DELETE FROM legacy_v1.ew_war WHERE war_arranger='{user}'; DELETE FROM legacy_v1.ew_avisos WHERE \"user\"='{user}'; DELETE FROM legacy_v1.ew_users WHERE \"user\"='{user}'" )
