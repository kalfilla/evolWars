<?php //el require_once valida si el fichero que estamos incluyendo esta ya incluido si lo esta, no lo include y si no lo esta lo incluye.?>
<?php require_once('includes/interface.DAO.php'); ?>
<?php
/*
*
*	DAO: DataBase Acces Objets
*	La funcion de esta clase es manipular, en este caso los usuarios, y hacer de intermediario entre estos y la base de datos.
*
*/
class userDAO implements iDAO{
	private $user;
	private $con;

	public function __construct($con){
		$this->con = $con;
	}

	//Crea un objeto en la BD
	/**
	 * Creamos un objeto en base de datos,
	 * Podemos recibir el objeto por paramentro o recuperarlo de la clase
	 *
	 *  @Out: 1 -> El proceso de creación a funcionado correctamente
	 *  @Out: 2 -> El usuario ya existe en la base de datos
	 *  @Out: 3 -> Error
	 *
	 */
	public function save($obj){
		if($obj==null){
			$obj = $this->user;
		}
		if($this->validateNewUser()) {
			$params[0] = $obj->getLogin();
			$params[1] = $obj->getPass();
			$params[2] = $obj->getEmail();
			$params[3] = $obj->getLevel();
			$params[4] = $obj->getNick();
			$params[5] = $obj->getNombre();
			$params[6] = $obj->getApellido1();
			$params[7] = $obj->getApellido2();
			$params[8] = $obj->getComunidad();
			$params[9] = $obj->getProvincia();
			$params[10] = $obj->getPoblacion();
			$params[11] = $obj->getNacimiento();

			if($this->con->ejecutarSQLParams("INSERT INTO ew_users(users_login, users_password, users_email, users_level, users_nick, users_nombre, users_apellido1, users_apellido2, users_comunidad, users_provincia, users_poblacion, users_nacimiento) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",$params)){
				return "1";
			} else {
				return "3";
			}
		} else {
			return "2";
		}
	}
	//Crea un objeto si no existe en la BD o si existe lo guarda en la BD
	public function saveOrUpdate($obj){
		if($obj!=null)
			if($obj->getId()!=null) $this->update($obj);
			else return $this->save($obj);
		else
			return $this->save($obj);
	}
	//Actualiza el objeto, existente en la BD
	public function update($obj){
		if($obj==null){
			$obj = $this->user;
		}
		$params[0] = $obj->getLogin();
		$params[1] = $obj->getPass();
		$params[2] = $obj->getEmail();
		$params[3] = $obj->getLevel();
		$params[4] = $obj->getNick();
		$params[5] = $obj->getNombre();
		$params[6] = $obj->getApellido1();
		$params[7] = $obj->getApellido2();
		$params[8] = $obj->getComunidad();
		$params[9] = $obj->getProvincia();
		$params[10] = $obj->getPoblacion();
		$params[11] = $obj->getNacimiento();

		$this->con->ejecutarSQLParams("UPDATE ew_users SET users_login=?, users_password=?, users_email=?, users_level=?, users_nick=?, users_nombre=?, users_apellido1=?, users_apellido2=?, users_comunidad=?, users_provincia=?, users_poblacion=?, users_nacimiento=?",$params);
	}
	//Elimina un objeto de la BD [Puede ser eliminar o dar de baja en la BD]
	public function delete($obj){
	}

	//Carga el objeto desde la BD
	public function load($id){
		if(!isset($this->user)) {
			$this->user = new userM();
		}
		$result = $this->con->consultarSQLParams("select * from `ew_users` where users_id= ?",$id);
		if($result->num_rows == 1){
			$row = $result->fetch_assoc();
			$this->user->setId($row["users_id"]);
			$this->user->setLogin($row["users_login"]);
			$this->user->setPass($row["users_password"]);
			$this->user->setEmail($row["users_email"]);
			$this->user->setLevel($row["users_level"]);
			$this->user->setNick($row["users_nick"]);
			$this->user->setSquad($row["users_squad"]);
			$this->user->setRank($row["users_rango"]);
			$this->user->setNombre($row["users_nombre"]);
			$this->user->setApellido1($row["users_apellido1"]);
			$this->user->setApellido2($row["users_apellido2"]);
			$this->user->setComunidad($row["users_comunidad"]);
			$this->user->setProvincia($row["users_provincia"]);
			$this->user->setPoblacion($row["users_poblacion"]);
			$this->user->setNacimiento($row["users_nacimiento"]);
			return true;
		} else { return false; }
	}
	//Devuelve el objeto instancia
	public function get(){
		return $this->user;
	}
	public function set($obj){

	}
	//Setea el objeto dentro de la clase donde el objeto es un registro de la BD
	public function setByBD($obj){
		if(!isset($this->user)) {
			$this->user = new userM();
		}
		$this->user->setId($obj["users_id"]);
		$this->user->setLogin($obj["users_login"]);
		$this->user->setPass($obj["users_password"]);
		$this->user->setEmail($obj["users_email"]);
		$this->user->setLevel($obj["users_level"]);
		$this->user->setNick($obj["users_nick"]);
		$this->user->setIsAdmin($obj["users_isAdmin"]);
		//$this->user->setSquad($obj["users_squad"]);
		//$this->user->setRank($obj["users_rango"]);
		$this->user->setNombre($obj["users_nombre"]);
		$this->user->setApellido1($obj["users_apellido1"]);
		$this->user->setApellido2($obj["users_apellido2"]);
		$this->user->setComunidad($obj["users_comunidad"]);
		$this->user->setProvincia($obj["users_provincia"]);
		$this->user->setPoblacion($obj["users_poblacion"]);
		$this->user->setNacimiento($obj["users_nacimiento"]);
	}
	//Setea el objeto pasandole las propiedades del mismo.
	public function setByParams($id,$login,$pass,$email,$level,$nick,$isAdmin,$nombre,$apellido1,$apellido2,$comunidad,$provincia,$poblacion,$nacimiento){
		if(!isset($this->user)) {
			$this->user = new userM();
		}
		$this->user->setId($id);
		$this->user->setLogin($login);
		$this->user->setPass($pass);
		$this->user->setEmail($email);
		$this->user->setLevel($level);
		$this->user->setNick($nick);
		$this->user->setNick($isAdmin);
		$this->user->setNombre($nombre);
		$this->user->setApellido1($apellido1);
		$this->user->setApellido2($apellido2);
		$this->user->setComunidad($comunidad);
		$this->user->setProvincia($provincia);
		$this->user->setPoblacion($poblacion);
		$this->user->setNacimiento($nacimiento);
	}
	//Esta función es especial y se engloba dentro del dao.
	public function setByForm(){
		if(!isset($this->user)) {
			$this->user = new userM();
		}
		$this->user->setLogin($_POST['_login']);
		$this->user->setPass($_POST['_passwordMD5']);
		$this->user->setEmail($_POST['_email']);
		$this->user->setLevel($_POST['_level']);
		$this->user->setNick($_POST['_nick']);
		$this->user->setNick($_POST['_isAdmin']);
		$this->user->setNombre($_POST['_nombre']);
		$this->user->setApellido1($_POST['_apellido1']);
		$this->user->setApellido2($_POST['_apellido2']);
		$this->user->setComunidad($_POST['_comunidad']);
		$this->user->setProvincia($_POST['_provincia']);
		$this->user->setPoblacion($_POST['_poblacion']);
		$this->user->setNacimiento($_POST['_nacimiento']);
	}
	//Devuelve un array con todos los objetos del tipo especificado.
	public function listAll(){
	}

	// Validamos si en el create ya existe el login
	private function validateNewUser(){
		$result = $this->con->consultarSQLParams("select * from `ew_users` where users_login = ?",$this->user->getLogin());
		debug("\n NUM ROWS: ".$result->num_rows);
		if ($result->num_rows >= 1) return false;
		else return true;
	}
}
?>