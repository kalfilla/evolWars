<?php
class teamM
{
	private ?int $id = null;
	private string $nombre = '';
	private ?int $uAlta = null;
	private ?int $falta = null;
	private ?int $umodif = null;
	private ?int $fmodif = null;
	private int $baja = 0;
	private ?int $ubaja = null;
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

	public function getUAlta(): ?int
	{
		return $this->uAlta;
	}

	public function setUAlta(?int $uAlta): void
	{
		$this->uAlta = $uAlta;
	}

	public function getFalta(): ?int
	{
		return $this->falta;
	}

	public function setFalta(?int $falta): void
	{
		$this->falta = $falta;
	}

	public function getUmodif(): ?int
	{
		return $this->umodif;
	}

	public function setUmodif(?int $umodif): void
	{
		$this->umodif = $umodif;
	}

	public function getFmodif(): ?int
	{
		return $this->fmodif;
	}

	public function setFmodif(?int $fmodif): void
	{
		$this->fmodif = $fmodif;
	}

	public function getBaja(): int
	{
		return $this->baja;
	}

	public function setBaja(int $baja): void
	{
		$this->baja = $baja;
	}

	public function getUbaja(): ?int
	{
		return $this->ubaja;
	}

	public function setUbaja(?int $ubaja): void
	{
		$this->ubaja = $ubaja;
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
