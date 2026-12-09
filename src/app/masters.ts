import { Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';

@Component({
  imports: [RouterLink, MatButtonModule],
  template: `
    <div class="stack">
      <h1>Maestros</h1>
      <section class="panel stack">
        <h2>Datos de referencia</h2>
        <div class="row">
          <a matButton="outlined" routerLink="/usuarios">Usuarios</a>
          <a matButton="outlined" routerLink="/equipos">Equipos</a>
          <a matButton="outlined" routerLink="/escuadras">Escuadras</a>
        </div>
      </section>
    </div>
  `,
})
export class Masters {}
