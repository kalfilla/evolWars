<?php
class userM
{
	private ?int $id = null;
	private string $login = '';
	private string $pass = '';
	private string $email = '';
	private int $level = 5;
	private string $nick = '';
	private string $nombre = '';
	private string $apellido1 = '';
	private string $apellido2 = '';
	private string $comunidad = '';
	private string $provincia = '';
	private string $poblacion = '';
	private string $nacimiento = '';
	private int $baja = 0;
	private ?int $deactivatedAt = null;
	private ?int $squad = null;
	private ?int $locationId = null;

	public function getId(): ?int
	{
		return $this->id;
	}

	public function setId(?int $id): void
	{
		$this->id = $id;
	}

	public function getLogin(): string
	{
		return $this->login;
	}

	public function setLogin(string $login): void
	{
		$this->login = $login;
	}

	public function getPass(): string
	{
		return $this->pass;
	}

	public function setPass(string $pass): void
	{
		$this->pass = $pass;
	}

	public function getEmail(): string
	{
		return $this->email;
	}

	public function setEmail(string $email): void
	{
		$this->email = $email;
	}

	public function getLevel(): int
	{
		return $this->level;
	}

	public function setLevel(int $level): void
	{
		$this->level = $level;
	}

	public function getNick(): string
	{
		return $this->nick;
	}

	public function setNick(string $nick): void
	{
		$this->nick = $nick;
	}

	public function getNombre(): string
	{
		return $this->nombre;
	}

	public function setNombre(string $nombre): void
	{
		$this->nombre = $nombre;
	}

	public function getApellido1(): string
	{
		return $this->apellido1;
	}

	public function setApellido1(string $apellido1): void
	{
		$this->apellido1 = $apellido1;
	}

	public function getApellido2(): string
	{
		return $this->apellido2;
	}

	public function setApellido2(string $apellido2): void
	{
		$this->apellido2 = $apellido2;
	}

	public function getComunidad(): string
	{
		return $this->comunidad;
	}

	public function setComunidad(string $comunidad): void
	{
		$this->comunidad = $comunidad;
	}

	public function getProvincia(): string
	{
		return $this->provincia;
	}

	public function setProvincia(string $provincia): void
	{
		$this->provincia = $provincia;
	}

	public function getPoblacion(): string
	{
		return $this->poblacion;
	}

	public function setPoblacion(string $poblacion): void
	{
		$this->poblacion = $poblacion;
	}

	public function getNacimiento(): string
	{
		return $this->nacimiento;
	}

	public function setNacimiento(string $nacimiento): void
	{
		$this->nacimiento = $nacimiento;
	}

	public function getBaja(): int
	{
		return $this->baja;
	}

	public function setBaja(int $baja): void
	{
		$this->baja = $baja;
	}

	public function getDeactivatedAt(): ?int
	{
		return $this->deactivatedAt;
	}

	public function setDeactivatedAt(?int $timestamp): void
	{
		$this->deactivatedAt = $timestamp;
	}

	public function isDeleted(): bool
	{
		return $this->baja !== 0;
	}

	public function getSquad(): ?int
	{
		return $this->squad;
	}

	public function setSquad(?int $squad): void
	{
		$this->squad = $squad;
	}
	public function getLocationId(): ?int { return $this->locationId; }
	public function setLocationId(?int $id): void { $this->locationId = $id; }
}
