import { DatePipe } from '@angular/common';
import { HttpErrorResponse } from '@angular/common/http';
import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormField, FormRoot, form, required } from '@angular/forms/signals';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { EMPTY, catchError, finalize, firstValueFrom, forkJoin, switchMap } from 'rxjs';
import {
  Ticket,
  TicketComment,
  TicketPriority,
  TicketStatus,
  UpdateTicketPayload,
} from '@core/models/ticket.model';
import { User } from '@core/models/user.model';
import { AuthService } from '@core/services/auth.service';
import { NotFound } from '@layout/not-found';
import { TicketService } from '@core/services/ticket.service';

@Component({
  selector: 'app-ticket-detail',
  imports: [RouterLink, DatePipe, FormRoot, FormField, NotFound],
  templateUrl: './ticket-detail.html',
})
export class TicketDetail implements OnInit {
  private readonly destroyRef = inject(DestroyRef);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly ticketService = inject(TicketService);
  protected readonly auth = inject(AuthService);

  protected readonly ticket = signal<Ticket | null>(null);
  protected readonly comments = signal<TicketComment[]>([]);
  protected readonly agents = signal<User[]>([]);
  protected readonly notFound = signal(false);
  protected readonly loading = signal(true);
  protected readonly savingMeta = signal(false);
  protected readonly editing = signal(false);
  protected readonly errorMessage = signal<string | null>(null);
  protected readonly commentError = signal<string | null>(null);

  protected readonly canEditContent = computed(() => {
    const t = this.ticket();
    const u = this.auth.currentUser();
    if (!t || !u) return false;
    return this.auth.isStaff() || (t.user_id === u.id && t.status === 'open');
  });

  protected readonly canComment = computed(() => {
    const t = this.ticket();
    if (!t) return false;
    if (this.auth.isStaff()) return true;
    return t.status !== 'closed';
  });

  protected readonly editModel = signal<{
    title: string;
    description: string;
    priority: TicketPriority;
  }>({
    title: '',
    description: '',
    priority: 'medium',
  });

  protected readonly editForm = form(
    this.editModel,
    (schema) => {
      required(schema.title, { message: 'El título es obligatorio.' });
      required(schema.description, { message: 'La descripción es obligatoria.' });
    },
    {
      submission: {
        action: async () => {
          const t = this.ticket();
          if (!t) return undefined;

          this.errorMessage.set(null);

          try {
            const updated = await firstValueFrom(
              this.ticketService.update(t.id, this.editModel()),
            );
            this.ticket.set(updated);
            this.editing.set(false);
            return undefined;
          } catch (err: unknown) {
            this.errorMessage.set(this.extractError(err, 'No se pudo actualizar el ticket.'));
            return undefined;
          }
        },
      },
    },
  );

  protected readonly commentModel = signal({
    body: '',
    is_internal: false,
  });

  protected readonly commentForm = form(
    this.commentModel,
    (schema) => {
      required(schema.body, { message: 'Escribe un comentario.' });
    },
    {
      submission: {
        action: async () => {
          const t = this.ticket();
          if (!t) return undefined;

          this.commentError.set(null);

          try {
            const payload = this.auth.isStaff()
              ? this.commentModel()
              : { body: this.commentModel().body };
            const created = await firstValueFrom(this.ticketService.createComment(t.id, payload));
            this.comments.update((list) => [...list, created]);
            this.commentForm().reset({ body: '', is_internal: false });
            return undefined;
          } catch (err: unknown) {
            this.commentError.set(this.extractError(err, 'No se pudo enviar el comentario.'));
            return undefined;
          }
        },
      },
    },
  );

  protected readonly statusLabels: Record<TicketStatus, string> = {
    open: 'Abierto',
    in_progress: 'En progreso',
    resolved: 'Resuelto',
    closed: 'Cerrado',
  };

  protected readonly priorityLabels: Record<TicketPriority, string> = {
    low: 'Baja',
    medium: 'Media',
    high: 'Alta',
    urgent: 'Urgente',
  };

  ngOnInit(): void {
    this.route.paramMap
      .pipe(
        switchMap((params) => {
          const rawId = params.get('id') ?? '';
          const id = Number(rawId);
          this.ticket.set(null);
          this.comments.set([]);
          this.editing.set(false);
          this.errorMessage.set(null);
          this.commentError.set(null);

          const invalidId = !/^[1-9][0-9]*$/.test(rawId) || !Number.isSafeInteger(id);
          this.notFound.set(invalidId);
          this.loading.set(!invalidId);

          if (invalidId) return EMPTY;

          return forkJoin({
            ticket: this.ticketService.get(id),
            comments: this.ticketService.listComments(id),
          }).pipe(
            catchError((err: unknown) => {
              if (err instanceof HttpErrorResponse && err.status === 404) {
                this.notFound.set(true);
              } else {
                this.errorMessage.set(this.extractError(err, 'No se pudo cargar el ticket.'));
              }
              return EMPTY;
            }),
            finalize(() => this.loading.set(false)),
          );
        }),
        takeUntilDestroyed(this.destroyRef),
      )
      .subscribe(({ ticket, comments }) => {
        this.ticket.set(ticket);
        this.comments.set(comments);
      });

    if (this.auth.isStaff()) {
      this.ticketService.listAgents().subscribe({
        next: (list) => this.agents.set(list),
      });
    }
  }

  protected startEdit(): void {
    const t = this.ticket();
    if (!t) return;
    this.editForm().reset({
      title: t.title,
      description: t.description,
      priority: t.priority,
    });
    this.editing.set(true);
  }

  protected cancelEdit(): void {
    this.editing.set(false);
  }

  protected updateField(payload: UpdateTicketPayload): void {
    const t = this.ticket();
    if (!t || this.savingMeta()) return;

    this.savingMeta.set(true);
    this.errorMessage.set(null);

    this.ticketService
      .update(t.id, payload)
      .pipe(finalize(() => this.savingMeta.set(false)))
      .subscribe({
        next: (updated) => this.ticket.set(updated),
        error: (err: unknown) => {
          this.errorMessage.set(this.extractError(err, 'No se pudo guardar el cambio.'));
        },
      });
  }

  protected onAssigneeChange(value: string): void {
    this.updateField({ assigned_to: value ? Number(value) : null });
  }

  protected deleteTicket(): void {
    const t = this.ticket();
    if (!t || !window.confirm(`¿Eliminar el ticket #${t.id}?`)) return;

    this.ticketService.remove(t.id).subscribe({
      next: () => void this.router.navigate(['/tickets']),
      error: (err: unknown) => {
        this.errorMessage.set(this.extractError(err, 'No se pudo eliminar el ticket.'));
      },
    });
  }

  private extractError(err: unknown, fallback: string): string {
    if (err instanceof HttpErrorResponse && err.error?.message) {
      return String(err.error.message);
    }
    return fallback;
  }
}