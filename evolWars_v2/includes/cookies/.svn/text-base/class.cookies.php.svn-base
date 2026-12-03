<?php
class cCookies{
	private $login_user;
	private $obstart = false;
	private $con;
	private $cookie_value;

	function __construct (/*str*/ $user,/*cBD*/$con) {
		$this->login_user = $user;
		$this->con = $con;
		$this->setObStart();
	}
	function __destruct(){
		$this->endObStart();
	}

	public function generarCookie() {
		$generatedcookie=md5($this->login_user."_".date('dmYHis'));
		setcookie("EWCCC",$generatedcookie,time()+60*60*24*5);
		//$parametros[0]=$generatedcookie;
		//$parametros[1]=$this->login_user;
		$parametros = Array($generatedcookie,$this->login_user);
		if($this->con->ejecutarSQLParams("update `ew_users` set users_cookie=? where users_login=?",$parametros)){
			//Si la ejecución a sido correcta  devolvemos true o false
			//No puede ser que alguien que le a dado a guardar el login y no se le guarde la cookie en la bd por lo que sea no este controlado.
			return true;
		} else {
			return false;
		}
	}

	public function comprobarCookie(/*str valor de la cookie*/ $cvalue) {
		$this->cookie_value = $cvalue;
		$result=$this->con->consultarSQLParams("select * from `ew_users` where users_cookie=?",$this->cookie_value);
		debug("\n NUM ROWS: ".$result->num_rows);
		if ($result->num_rows == 1) {
			$row = $result->fetch_assoc();
			$this->login_user=$row["users_login"];
			$this->GenerarCookie();
			$login = new cLogin($row["users_login"],$row["users_password"],new cBD);
			$login->doLogin();
			return true;
		}
		return false;
	}

	public function limpiarCookie(){
		$generatedcookie=md5($this->login_user."_".date('dmYHis'));
		setcookie("EWCCC",$generatedcookie,time()-60*60*24*5);
	}

	//Esta función inicializa el buffer ob_start (ABSTRAYENDOLO DE LAS CLASSES)
	private function setObStart(){
		if(!$this->obstart){
			ob_start();
			$this->obstart=true;
		}
	}
	private function endObStart(){
		if($this->obstart){
			$this->obstart=false;
			ob_end_flush();
		}
	}
}


?>