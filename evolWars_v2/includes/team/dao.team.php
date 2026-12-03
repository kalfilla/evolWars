<?php //el require_once valida si el fichero que estamos incluyendo esta ya incluido si lo esta, no lo include y si no lo esta lo incluye.?>
<?php require_once('includes/interface.DAO.php'); ?>
<?php
/*
*
*	DAO: DataBase Acces Objets
*	La funcion de esta clase es manipular, en este caso los usuarios, y hacer de intermediario entre estos y la base de datos.
*
*/
class teamDAO implements iDAO{
	private $team;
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
	 *  @Out: 2 -> El team ya existe en la base de datos
	 *  @Out: 3 -> Error
	 *
	 */
	public function save($obj){
		if($obj==null){
			$obj = $this->team;
		}
		if($this->validateNewTeam()){
			$params[0] = $obj->getNombre();
			$params[1] = $obj->getUAlta();
			$params[2] = $obj->getFalta();

			if($this->con->ejecutarSQLParams("INSERT INTO ew_teams(teams_nombre,teams_userAlta,teams_fechaAlta) VALUES (?,?,?)",$params)){
				return "1";
			} else {
				return "3";
			}		
		}
		else
		return "2";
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
			$obj = $this->team;
		}
			$params[0] = $obj->getNombre();
			$params[1] = $obj->getUAlta();
			$params[2] = $obj->getFalta();
			$params[3] = $obj->getUmodif();
			$params[4] = $obj->getFmodif();
			$params[5] = $obj->getBaja();
			$params[6] = $obj->getUbaja();
			$params[7] = $obj->getFbaja();

		$this->con->ejecutarSQLParams("UPDATE ew_teams SET teams_nombre=?, teams_userAlta=?, teams_fechaAlta=?, teams_userModi=?, teams_fechaModi=?, teams_baja=?, teams_userBaja=?, teams_fechaBaja=?",$params);
	}
	//Elimina un objeto de la BD [Puede ser eliminar o dar de baja en la BD]
	public function delete($obj){
	}

	//Carga el objeto desde la BD
	public function load($id){
		$result = $this->con->consultarSQLParams("select * from `ew_teams` where teams_id= ?",$id);
		$row = $result->fetch_assoc();
		$this->team->setId($row["teams_id"]);
		$this->team->setNombre($row["teams_nombre"]);
		$this->team->setUAlta($row["teams_userAlta"]);
	    $this->team->setFalta($row["teams_fechaAlta"]);
		$this->team->setUmodif($row["teams_userModi"]);
		$this->team->setFmodif($row["teams_fechaModi"]);
		$this->team->setBaja($row["teams_baja"]);
		$this->team->setUbaja($row["teams_userBaja"]);
		$this->team->setFbaja($row["teams_fechaBaja"]);
	}
	//Devuelve el objeto instancia
	public function get(){
		return $this->team;
	}
	public function set($obj){

	}
	//Setea el objeto dentro de la clase donde el objeto es un registro de la BD
	public function setByBD($obj){
		if(!isset($this->team)) {
			$this->team = new teamM();
		}
		$this->team->setId($obj["teams_id"]);
		$this->team->setNombre($obj["teams_nombre"]);
		$this->team->setUAlta($obj["teams_userAlta"]);
	    $this->team->setFalta($obj["teams_fechaAlta"]);
		$this->team->setUmodif($obj["teams_userModi"]);
		$this->team->setFmodif($obj["teams_fechaModi"]);
		$this->team->setBaja($obj["teams_baja"]);
		$this->team->setUbaja($obj["teams_userBaja"]);
		$this->team->setFbaja($obj["teams_fechaBaja"]);
	}
	//Setea el objeto pasandole las propiedades del mismo.
	public function setByParams($id,$nombre,$ualta,$falta,$umodif,$fmodif,$baja,$ubaja,$fbaja){
		if(!isset($this->team)) {
			$this->team = new teamM();
		}
		$this->team->setId($id);
		$this->team->setNombre($nombre);
		$this->team->setUAlta($ualta);
	    $this->team->setFalta($falta);
		$this->team->setUmodif($umodif);
		$this->team->setFmodif($fmodif);
		$this->team->setBaja($baja);
		$this->team->setUbaja($ubaja);
		$this->team->setFbaja($fbaja);
	}
	//Esta función es especial y se engloba dentro del dao.
	public function setByForm(){
		if(!isset($this->team)) {
			$this->team = new teamM();
		}
		$this->team->setNombre($_POST['_nombre']);
		$user = $_SESSION["user"];
		$this->team->setUAlta($user->getId());
		$this->team->setFalta(empty($_POST['_falta']) ? time() : strtotime($_POST['_falta']));
	}
	//Devuelve un array con todos los objetos del tipo especificado.
	public function listAll(){
	}

	// Validamos si en el create ya existe el login
	private function validateNewTeam(){
		$result = $this->con->consultarSQLParams("select * from `ew_teams` where teams_nombre = ?",$this->team->getNombre());
		debug("\n NUM ROWS: ".$result->num_rows);
		if ($result->num_rows >= 1) return false;
		else return true;
	}
}
?>