<?php //el require_once valida si el fichero que estamos incluyendo esta ya incluido si lo esta, no lo include y si no lo esta lo incluye.?>
<?php require_once('includes/interface.DAO.php'); ?>
<?php
/*
*
*	DAO: DataBase Acces Objets
*	La funcion de esta clase es manipular, en este caso los usuarios, y hacer de intermediario entre estos y la base de datos.
*
*/
class squadDAO implements iDAO{
	private $squad;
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
			$obj = $this->squad;
		}
		if($this->validateNewSquad()) {
			$params[0] = $obj->getNombre();
			$params[1] = $obj->getTeam();
			if($obj->getFalta()==null){
				$params[2] = mktime(0, 0, 0, date('m'), date('d'), date('Y'));
			} else {
				$params[2] = $obj->getFalta();
			}
			if($this->con->ejecutarSQLParams("INSERT INTO ew_squads(squads_nombre, squads_teams_id,squads_fechaAlta) VALUES (?,?,?)",$params)){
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
			$obj = $this->squad;
		}
			$params[0] = $obj->getNombre();
			$params[1] = $obj->getFalta();
			$params[2] = $obj->getBaja();
			$params[3] = $obj->getFbaja();

		$this->con->ejecutarSQLParams("UPDATE ew_squads SET squads_nombre=?, squads_fechaAlta=?, squads_baja=?, squads_fechaBaja=?",$params);
	}
	//Elimina un objeto de la BD [Puede ser eliminar o dar de baja en la BD]
	public function delete($obj){
	}

	//Carga el objeto desde la BD
	public function load($id){
		$result = $this->con->consultarSQLParams("select * from `ew_squads` where squads_id= ?",$id);
		$row = $result->fetch_assoc();
		$this->squad->setId($row["squads_id"]);
		$this->squad->setNombre($row["squads_nombre"]);
		$this->squad->setFalta($row["squads_fechaAlta"]);
		$this->squad->setBaja($row["squads_baja"]);
		$this->squad->setFbaja($row['squads_fechaBaja']);
	}
	//Devuelve el objeto instancia
	public function get(){
		return $this->squad;
	}
	public function set($obj){
		$this->squad->id=$obj->id;
		$this->squad->nombre=$obj->nombre;
		$this->squad->falta=$obj->falta;
		$this->squad->baja=$obj->baja;
		$this->squad->fbaja=$obj->fbaja;
	}
	//Setea el objeto dentro de la clase donde el objeto es un registro de la BD
	public function setByBD($obj){
		if(!isset($this->squad)) {
			$this->squad = new squadM();
		}
		$this->squad->setId($obj["squads_id"]);
		$this->squad->setNombre($obj["squads_nombre"]);
		$this->squad->setFalta($obj["squads_fechaAlta"]);
		$this->squad->setBaja($obj["squads_baja"]);
		$this->squad->setFbaja($obj['squads_fechaBaja']);
	}
	//Setea el objeto pasandole las propiedades del mismo.
	public function setByParams($id,$nombre,$falta,$baja,$fbaja){
		if(!isset($this->squad)) {
			$this->squad = new squadM();
		}
		$this->squad->setId($id);
		$this->squad->setNombre($nombre);
		$this->squad->setFalta($falta);
		$this->squad->setBaja($baja);
		$this->squad->setFbaja($fbaja);
	}
	//Esta función es especial y se engloba dentro del dao.
	public function setByForm(){
		if(!isset($this->squad)) {
			$this->squad = new squadM();
		}
		$this->squad->setNombre($_POST['_nombre']);
		$this->squad->setFalta(empty($_POST['_falta']) ? time() : strtotime($_POST['_falta']));
		if(isset($_POST['_baja']))
			$this->squad->setBaja($_POST['_baja']);
			else $this->squad->setBaja(0);
		if(isset($_POST['_fbaja']))
			$this->squad->setFbaja($_POST['_fbaja']);
		else $this->squad->setFbaja('');
		$this->squad->setTeam((int) ($_POST['_team'] ?? 0) > 0 ? (int) $_POST['_team'] : null);
	}
	//Devuelve un array con todos los objetos del tipo especificado.
	public function listAll(){
	}

	// Validamos si en el create ya existe el login
	private function validateNewSquad(){
		$result = $this->con->consultarSQLParams("select * from `ew_squads` where squads_nombre = ?",$this->squad->getNombre());
		debug("\n NUM ROWS: ".$result->num_rows);
		if ($result->num_rows >= 1) return false;
		else return true;
	}
}
?>