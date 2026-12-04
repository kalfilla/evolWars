<?php
class squadM
{
	private ?int $id = null;
	private string $nombre = '';
	private ?int $team = null;
	private ?int $falta = null;
	private int $baja = 0;
	private ?int $fbaja = null;

	public function getId(): ?int
	{
		return $this->id;
	}

	public function setId(?int $id): void
	{
		$this->id = $id;
	}

	public function getNombre(): string
	{
		return $this->nombre;
	}

	public function setNombre(string $nombre): void
	{
		$this->nombre = $nombre;
	}

	public function getTeam(): ?int
	{
		return $this->team;
	}

	public function setTeam(?int $team): void
	{
		$this->team = $team;
	}

	public function getFalta(): ?int
	{
		return $this->falta;
	}

	public function setFalta(?int $falta): void
	{
		$this->falta = $falta;
	}

	public function getBaja(): int
	{
		return $this->baja;
	}

	public function setBaja(int $baja): void
	{
		$this->baja = $baja;
	}

	public function getFbaja(): ?int
	{
		return $this->fbaja;
	}

	public function setFbaja(?int $fbaja): void
	{
		$this->fbaja = $fbaja;
	}
}
