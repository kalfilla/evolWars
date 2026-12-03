<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<?php

class squadM{
	private $id;
	private $nombre;
	private $team;
	private $falta;
	private $baja;
	private $fbaja;
	
	public function get(){
		return $this;
	}
	
	public function set($obj){
		$this->id=$obj->id;
		$this->nombre=$obj->nombre;
		$this->falta=$obj->falta;
		$this->baja=$obj->baja;
		$this->fbaja=$obj->fbaja;
	}
	
	public function setId($id){
		$this->id= $id;
	}
	
	public function getId(){
		return $this->id;
	}
	
	public function setNombre($nombre){
		$this->nombre = $nombre;
	}
	
	public function getNombre(){
		return $this->nombre;
	}
	
	public function setFalta($falta){
		$this->falta=$falta;
	}
	
	public function getFalta(){
		return $this->falta;
	}
	
	public function setBaja($baja){
		$this->baja=$baja;
	}
	
	public function getBaja(){
		return $this->baja;
	}
	
	public function setFbaja($fbaja){
		$this->fbaja=$fbaja;
	}
	
	public function getFbaja(){
		return $this->fbaja;
	}
	
	public function setTeam($team){
		$this->team=$team;
	}
	
	public function getTeam(){
		return $this->team;
	}
	
}