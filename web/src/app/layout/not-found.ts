import { Component, input } from '@angular/core';
import { RouterLink } from '@angular/router';

@Component({
  selector: 'app-not-found',
  imports: [RouterLink],
  template: `
    <section class="mx-auto max-w-xl space-y-4 border border-zinc-200 bg-white p-8 sm:p-12">
      <p class="font-mono text-sm text-zinc-500">404</p>
      <h1 class="text-2xl font-semibold tracking-tight text-zinc-950">{{ heading() }}</h1>
      <p class="text-sm text-zinc-600">{{ description() }}</p>
      <a
        routerLink="/tickets"
        class="inline-flex bg-zinc-950 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800"
      >
        Volver a tickets
      </a>
    </section>
  `,
  host: { class: 'block px-4 py-8' },
})
export class NotFound {
  readonly heading = input('Página no encontrada');
  readonly description = input('La dirección que has abierto no corresponde a ninguna página.');
}
