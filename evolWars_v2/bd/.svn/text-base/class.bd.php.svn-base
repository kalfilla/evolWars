<?php
/*
 * Capa de conexión a la Base de Datos (BD).
 * Los parametros estan guardados en el fichero de globa_variables.
 */
class cBD{
	private $con;
	private $total_consultas;
	private $con_opened = false;
	private $sp = NULL;
	private $stmt = NULL;

	function __construct() {
		//La conexión se abrirá cuando se ejecuta la primera consulta.
		//$this->openCon();
	}

	function __destruct() {
		$this->cerrarCon();
	}

	//Este metodo ejecuta una consulta SQL y devuelve una array
	public function consultarSQL($strSql){
		//Validamos conectividad, si no tenemos reconectamos.
		if(!$this->con_opened) {
			$this->openCon();
		}
		$con = $this->con;
		global_functions::debugBD("Consuta: ".$strSql);		
		$result = $con->query($strSql);
		return $result;
	}
	//En esta funcion preparamos una consulta via parametros, la ejecutamos y devolvemos la query
	//Esta funcion hace servir las dos classes que abajo podemos observar
	public function consultarSQLParams($strSQL,$params){
		//Validamos conectividad, si no tenemos reconectamos.
		if(!$this->con_opened) {
			$this->openCon();
		}
		global_functions::debugBD("SQL: ".$strSQL);
		$stmt = $this->con->prepare($strSQL);
		$this->sp = new Statement_Parameter();
		$num_params=0;
		$num_params_ok=0;
		$result=NULL;
		if(gettype($params)=="array"){
			foreach ($params as $param) {
				if($this->addParam($param)) $num_params_ok++;
				$num_params++;
			}
		} else {
			if($this->addParam($params)) $num_params_ok++;
			$num_params++;
		}
		debugBD("num_params_ok: ".$num_params_ok);
		debugBD("num_params: ".$num_params);
		if($num_params_ok==$num_params){
			$this->sp->Bind_Params($stmt);
			//ejecutamos la select
			$stmt->execute();
			//transformamos el statement en result set
			$stmt->store_result();
			return $stmt;
		}
		return NULL;
	}

	//En esta funcion ejecutaremos una consulta via parametros, la ejecutamos y devolvemos true o false dependiendo si se ha ejecutado correctamente
	//Esta funcion hace servir las dos classes que abajo podemos observar
	public function ejecutarSQLParams($strSQL,$params){
		//Validamos conectividad, si no tenemos reconectamos.
		if(!$this->con_opened) {
			$this->openCon();
		}
		debugBD("SQL: ".$strSQL);
		$stmt = $this->con->prepare($strSQL);
		$this->sp = new Statement_Parameter();
		$num_params=0;
		$num_params_ok=0;
		$result=NULL;
		if(gettype($params)=="array"){
			foreach ($params as $param) {
				if($this->addParam($param,$num_params)) $num_params_ok++;
				$num_params++;
			}
		} else {
			if($this->addParam($params)) $num_params_ok++;
			$num_params++;
		}
		debugBD("num_params_ok: ".$num_params_ok);
		debugBD("num_params: ".$num_params);
		if($num_params_ok==$num_params){
			$this->sp->Bind_Params($stmt);
			//ejecutamos la select
			$stmt->execute();
			//Recordemos que en mysql se pueden hacer multiples inserts...
			//Documentación del STMT -> http://us2.php.net/manual/en/mysqli-stmt.affected-rows.php
			if($stmt->affected_rows > 0){
				return true;
			}
			return false;
		}
		return false;
	}
	/**
	 * Esta función recibe dos parametros de los cuales el segundo tiende a ser ""
	 * esto es asi porque a veces por el funcionamiento que le hemos dado uno o mas parametros
	 * tienen el mismo con lo que no se guardan correctamente
	 * Por eso pasamos el indice del parametro tambien, asi garantizamos que siempre es unico.
	 */
	private function addParam($param,$numParam = ""){
		debugBD("param[".$numParam."](".gettype($param)."): ".$param);
		switch (gettype($param)){
			case "boolean":
				$bool=0;
				if($param){	$bool=1; }
				$this->sp->Add_Parameter('p_'.str_replace("/", "_", $param).$numParam, global_variables::$STATEMENT_TYPE_INTEGER,$bool);
				return true;
			case "integer":
				$this->sp->Add_Parameter('p_'.str_replace("/", "_", $param).$numParam, global_variables::$STATEMENT_TYPE_INTEGER,$param);
				return true;
			case "double":
				$this->sp->Add_Parameter('p_'.str_replace("/", "_", $param).$numParam, global_variables::$STATEMENT_TYPE_DOUBLE,$param);
				return true;
			case "string":
				$this->sp->Add_Parameter('p_'.str_replace("/", "_", $param).$numParam, global_variables::$STATEMENT_TYPE_STRING,$param);
				return true;
			case "array":
				return false;
			case "object":
				return false;
			case "resource":
				return false;
			case "NULL":
				return false;
			case "unknown type":
				return false;
			default:
				return false;
		}
	}

	//Abre la conexion con la BD
	private function openCon(){
		if(!global_variables::$haveCON){
			//Establecemos la conexión y obtenemos la ID de la conexión o muestra mensaje del error producido
			$this->con = new mysqli_Extended(global_variables::$bd_servidor,global_variables::$bd_usuario,global_variables::$bd_password,global_variables::$bd_bbdd);
			if (mysqli_connect_error()) {
				die('Connect Error (' . mysqli_connect_errno() . ') '
				. mysqli_connect_error());
			} else {
				$this->con_opened = true;
				global_variables::$haveCON = true;
				global_variables::$CON = &$this->con;
			}
		} else {
			$this->con_opened = true;
			$this->con = &global_variables::$CON;
		}
	}
	private function cerrarCon(){
		if(global_variables::$haveCON){
			$this->con->close();
			$this->con_opened = false;
			global_variables::$haveCON = false;
			global_variables::$CON = null;
		}
	}

}

class Statement_Parameter
{
	private $_array = array();

	public function __constructor(){
	}

	public function Add_Parameter($name, $type, $value = NULL) {
		$this->_array[$name] = array("type" => $type, "value" => $value);
	}

	public function Get_Type_String()
	{
		$types = "";

		foreach($this->_array as $name => $la)
		$types .= $la['type'];

		return $types;
	}

	public function Set_Parameter($name, $value)
	{
		if (isset($this->_array[$name]))
		{
			$this->_array[$name]["value"] = $value;
			return true;
		}
		return false;
	}

	public function Bind_Params(&$stmt)
	{
		$ar = Array();
		$ar[] = $this->Get_Type_String();
		global_functions::debugBD("paramCount: ".count($this->_array));
		foreach($this->_array as $name => $la){
			$ar[] = &$this->_array[$name]['value'];
		}
		return call_user_func_array(array($stmt, 'bind_param'),$ar);
	}
}

class mysqli_Extended extends mysqli
{
	protected $selfReference;

	public function __construct($dbHost, $dbUsername, $dbPassword, $dbDatabase) {
		parent::__construct($dbHost, $dbUsername, $dbPassword, $dbDatabase);

	}

	public function prepare($query) {
		$stmt = new stmt_Extended($this, $query);
		return $stmt;
	}
}

class stmt_Extended extends mysqli_stmt
{
	protected $varsBound = false;
	protected $results;

	public function __construct($link, $query) {
		parent::__construct($link, $query);
	}

	public function fetch_assoc() {

		if (!$this->varsBound) {
			$meta = $this->result_metadata();
			while ($column = $meta->fetch_field()) {
				$columnName = str_replace(' ', '_', $column->name);
				$bindVarArray[] = &$this->results[$columnName];
			}
			call_user_func_array(array($this, 'bind_result'), $bindVarArray);
			$this->varsBound = true;
		}

		if ($this->fetch() != null) {
			foreach ($this->results as $k => $v) {
				$results[$k] = $v;
			}
			return $results;
		} else {
			return null;
		}
	}
}
?>
