CREATE TABLE legacy_v2.ew_masters (
    code text PRIMARY KEY,
    label text NOT NULL,
    parent_code text REFERENCES legacy_v2.ew_masters(code)
);

CREATE TABLE legacy_v2.ew_master_data (
    id integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    master_code text NOT NULL REFERENCES legacy_v2.ew_masters(code),
    parent_id integer REFERENCES legacy_v2.ew_master_data(id),
    code text NOT NULL,
    label varchar(160) NOT NULL,
    UNIQUE NULLS NOT DISTINCT (master_code, parent_id, code)
);
CREATE INDEX ew_master_data_parent_idx ON legacy_v2.ew_master_data(parent_id);

INSERT INTO legacy_v2.ew_masters VALUES ('country', 'País', NULL);
INSERT INTO legacy_v2.ew_masters VALUES ('region', 'Comunidad', 'country');
INSERT INTO legacy_v2.ew_masters VALUES ('province', 'Provincia', 'region');
INSERT INTO legacy_v2.ew_masters VALUES ('town', 'Población', 'province');
INSERT INTO legacy_v2.ew_master_data (master_code, code, label) VALUES ('country', 'ES', 'España');

-- Initial catalog. Other towns and countries can be added from Masters.
INSERT INTO legacy_v2.ew_master_data (master_code, parent_id, code, label)
SELECT 'region', country.id, region.code, region.label
FROM legacy_v2.ew_master_data country CROSS JOIN (VALUES
 ('01','Andalucía'),('02','Aragón'),('03','Asturias'),('04','Illes Balears'),
 ('05','Canarias'),('06','Cantabria'),('07','Castilla y León'),('08','Castilla-La Mancha'),
 ('09','Cataluña'),('10','Comunitat Valenciana'),('11','Extremadura'),('12','Galicia'),
 ('13','Comunidad de Madrid'),('14','Región de Murcia'),('15','Navarra'),('16','País Vasco'),
 ('17','La Rioja'),('18','Ceuta'),('19','Melilla')
) region(code,label) WHERE country.master_code = 'country' AND country.code = 'ES';

INSERT INTO legacy_v2.ew_master_data (master_code, parent_id, code, label)
SELECT 'province', region.id, province.code, province.label
FROM legacy_v2.ew_master_data region JOIN (VALUES
 ('01','04','Almería'),('01','11','Cádiz'),('01','14','Córdoba'),('01','18','Granada'),
 ('01','21','Huelva'),('01','23','Jaén'),('01','29','Málaga'),('01','41','Sevilla'),
 ('02','22','Huesca'),('02','44','Teruel'),('02','50','Zaragoza'),('03','33','Asturias'),
 ('04','07','Illes Balears'),('05','35','Las Palmas'),('05','38','Santa Cruz de Tenerife'),
 ('06','39','Cantabria'),('07','05','Ávila'),('07','09','Burgos'),('07','24','León'),
 ('07','34','Palencia'),('07','37','Salamanca'),('07','40','Segovia'),('07','42','Soria'),
 ('07','47','Valladolid'),('07','49','Zamora'),('08','02','Albacete'),('08','13','Ciudad Real'),
 ('08','16','Cuenca'),('08','19','Guadalajara'),('08','45','Toledo'),('09','08','Barcelona'),
 ('09','17','Girona'),('09','25','Lleida'),('09','43','Tarragona'),('10','03','Alicante'),
 ('10','12','Castellón'),('10','46','Valencia'),('11','06','Badajoz'),('11','10','Cáceres'),
 ('12','15','A Coruña'),('12','27','Lugo'),('12','32','Ourense'),('12','36','Pontevedra'),
 ('13','28','Madrid'),('14','30','Murcia'),('15','31','Navarra'),('16','01','Álava'),
 ('16','20','Gipuzkoa'),('16','48','Bizkaia'),('17','26','La Rioja'),('18','51','Ceuta'),
 ('19','52','Melilla')
) province(region_code,code,label) ON province.region_code = region.code
WHERE region.master_code = 'region';

INSERT INTO legacy_v2.ew_master_data (master_code, parent_id, code, label)
SELECT 'town', province.id, 'capital', COALESCE(capital.label, province.label)
FROM legacy_v2.ew_master_data province LEFT JOIN (VALUES
 ('01','Vitoria-Gasteiz'),('07','Palma'),('12','Castelló de la Plana'),('20','Donostia / San Sebastián'),
 ('26','Logroño'),('31','Pamplona'),('33','Oviedo'),('35','Las Palmas de Gran Canaria'),
 ('39','Santander'),('46','València'),('48','Bilbao')
) capital(code,label) ON capital.code = province.code
WHERE province.master_code = 'province';

ALTER TABLE legacy_v2.ew_users ADD COLUMN users_location_id integer REFERENCES legacy_v2.ew_master_data(id);
