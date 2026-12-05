-- Datos sintéticos: solo CI, nunca importar en el alojamiento.
CREATE TABLE autores (id_autor VARCHAR(11) NOT NULL PRIMARY KEY, apellido VARCHAR(15) NOT NULL,nombre VARCHAR(15) NOT NULL,telefono VARCHAR(12) NOT NULL,direccion VARCHAR(20) NOT NULL,ciudad VARCHAR(15) NOT NULL,estado VARCHAR(2) NOT NULL,pais VARCHAR(3) NOT NULL,cod_postal INT NOT NULL) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE biografias (id_autor VARCHAR(11) NOT NULL PRIMARY KEY,biografia VARCHAR(255) NOT NULL) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE titulo_autor (id_autor VARCHAR(11) NOT NULL,id_titulo VARCHAR(6) NOT NULL,ord_au VARCHAR(1) NOT NULL,derechos INT NOT NULL,PRIMARY KEY(id_autor,id_titulo)) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE ventas (id_tienda VARCHAR(4) NOT NULL,num_orden VARCHAR(18) NOT NULL,fecha DATETIME NOT NULL,KEY(id_tienda)) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE detalle_venta (id_tienda VARCHAR(4) NOT NULL,num_orden VARCHAR(18) NOT NULL,id_titulo VARCHAR(6) NOT NULL,cantidad INT NOT NULL,descuento INT NOT NULL,PRIMARY KEY(id_tienda,num_orden,id_titulo)) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE descuento (id_tienda VARCHAR(4) NOT NULL,tipo_descuento VARCHAR(20) NOT NULL,cant_min INT NOT NULL,cant_max INT NOT NULL,descuento DOUBLE NOT NULL,KEY(id_tienda)) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE derechos (id_titulo VARCHAR(6) NOT NULL,rango_bajo INT NOT NULL,rango_alto INT NOT NULL,derechos INT NOT NULL,PRIMARY KEY(id_titulo,rango_bajo,rango_alto)) ENGINE=MyISAM DEFAULT CHARSET=latin1;
INSERT INTO autores VALUES ('QA-01','Prueba','Autor','0000000000','Direccion prueba','Boston','MA','USA',12345);
INSERT INTO biografias VALUES ('QA-01','Biografia de prueba');
INSERT INTO titulo_autor VALUES ('QA-01','BU1032','1',100);
INSERT INTO ventas VALUES ('7066','ORD-QA','2000-01-01 12:00:00'),('7066','ORD-QA','2000-01-02 12:00:00');
INSERT INTO detalle_venta VALUES ('7066','ORD-QA','BU1032',4,10);
INSERT INTO descuento VALUES ('','General QA',0,0,10.5);
INSERT INTO derechos VALUES ('BU1032',0,100,10);
