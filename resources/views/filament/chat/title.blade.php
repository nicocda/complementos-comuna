@php($other = $this->other())

{{ $this->with === null ? 'Canal general' : ($other?->name ?? 'Usuario inexistente') }}
@if ($this->with !== null)
    <span class="chat-meta">{{ $other?->isOnline() ? 'conectado' : 'desconectado' }}</span>
@endif
