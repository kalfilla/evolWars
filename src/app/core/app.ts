import { Component } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { SiteFooter } from '../layout/site-footer';
import { SiteHeader } from '../layout/site-header';

@Component({
  selector: 'ew-app',
  imports: [RouterOutlet, SiteHeader, SiteFooter],
  templateUrl: './app.html',
  styleUrl: './app.css',
})
/** Root shell keeps the shared header, active route, and footer mounted together. */
export class App {}
