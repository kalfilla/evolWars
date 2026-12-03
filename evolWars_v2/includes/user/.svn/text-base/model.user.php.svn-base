<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<?php
/*
*
*	Este archivo contiene un ejemplo de creación de un objeto vacio
*	el cual sera trabajado desde su correspondiente DAO (DataBase Acces Object) que sea la que nos maneje estos objetes
*
*/
class userM{
	private $id;
	private $login;
	private $password;
	private $email;
	private $level;
	private $nick;
	private $isAdmin;
	private $nombre;
	private $apellido1;
	private $apellido2;
	private $comunidad;
	private $provincia;
	private $poblacion;
	private $nacimiento;
	private $cookie;
	private $userAlta;
	private $fechaAlta;
	private $userModi;
	private $fechaModi;
	private $baja;
	private $userBaja;
	private $fechaBaja;

	//http://php.mirror.facebook.net/manual/en/language.references.pass.php
	//Devolvemos la referencia a esta clase.
	public function get(){
		return $this;
	}
	//Pasamos la variable por referencia, todo lo que se haga se modifcara directamente.
	public function set($obj){
		$this->id=$obj->id;
		$this->login=$obj->login;
		$this->password=$obj->password;
		$this->email=$obj->email;
		$this->level=$obj->level;
		$this->nick=$obj->nick;
		$this->isAdmin=$obj->isAdmin;
		$this->nombre=$obj->nombre;
		$this->apellido1=$obj->apellido1;
		$this->apellido2=$obj->apellido2;
		$this->comunidad=$obj->comunidad;
		$this->provincia=$obj->provincia;
		$this->poblacion=$obj->poblacion;
		$this->nacimiento=$obj->nacimiento;
		$this->cookie=$obj->cookie;
		$this->userAlta=$obj->userAlta;
		$this->fechaAlta=$obj->fechaAlta;
		$this->userModi=$obj->userModi;
		$this->fechaModi=$obj->fechaModi;
		$this->baja=$obj->baja;
		$this->userBaja=$obj->userBaja;
		$this->fechaBaja=$obj->fechaBaja;
	}
	public function getId(){
		return $this->id;
	}
	public function setId($id){
		$this->id = $id;
	}
	public function getLogin(){
		return $this->login;
	}
	public function setLogin($login){
		$this->login=$login;
	}
	public function getPass(){
		return $this->pass;
	}
	public function setPass($pass){
		$this->pass=$pass;
	}
	public function getEmail(){
		return $this->email;
	}
	public function setEmail($email){
		$this->email=$email;
	}
	public function getLevel(){
		return $this->level;
	}
	public function setLevel($level){
		$this->level=$level;
	}
	public function getNick(){
		return $this->nick;
	}
	public function setNick($nick){
		$this->nick=$nick;
	}
	public function setIsAdmin($isAdmin){
		$this->isAdmin=$isAdmin;
	}
	public function getIsAdmin(){
		return $this->isAdmin;
	}
	public function getNombre(){
		return $this->nombre;
	}
	public function setNombre($nombre){
		$this->nombre=$nombre;
	}
	public function getApellido1(){
		return $this->apellido1;
	}
	public function setApellido1($apellido1){
		$this->apellido1=$apellido1;
	}
	public function getApellido2(){
		return $this->apellido2;
	}
	public function setApellido2($apellido2){
		$this->apellido2=$apellido2;
	}
	public function getComunidad(){
		return $this->comunidad;
	}
	public function setComunidad($comunidad){
		$this->comunidad=$comunidad;
	}
	public function getProvincia(){
		return $this->provincia;
	}
	public function setProvincia($provincia){
		$this->provincia=$provincia;
	}
	public function getPoblacion(){
		return $this->poblacion;
	}
	public function setPoblacion($poblacion){
		$this->poblacion=$poblacion;
	}
	public function getNacimiento(){
		return date('dd/MM/yyyy',$this->nacimiento);
	}
	public function setNacimiento($nacimiento){
		$day=(int)substr($nacimiento,0,2);
		$month=(int)substr($nacimiento,3,2);
		$year=(int)substr($nacimiento,6,4);
		$this->nacimiento=mktime(0, 0, 0, $month, $day, $year);
	}

}
?>