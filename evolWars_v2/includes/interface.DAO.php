<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<?php
//Información sobre interficies
//http://www.tuxradar.com/practicalphp/6/17/0
interface iDAO{
	//Crea un objeto en la BD
	public function save($obj);
	//Crea un objeto si no existe en la BD o si existe lo guarda en la BD
	public function saveOrUpdate($obj);
	//Actualiza el objeto, existente en la BD
	public function update($obj);
	//Elimina un objeto de la BD [Puede ser eliminar o dar de baja en la BD] 
	public function delete($obj);

	//Carga el objeto desde la BD
	public function load($id);
	//Devuelve el objeto instancia
	public function get();
	//Setea el objeto dentro de la clase
	public function set($obj);
	//Setea el objeto pasandole las propiedades del mismo. [OPTIONAL]
	//public function setByParams(params ...);
	
	//Devuelve un array con todos los objetos del tipo especificado.
	public function listAll();
}
?>