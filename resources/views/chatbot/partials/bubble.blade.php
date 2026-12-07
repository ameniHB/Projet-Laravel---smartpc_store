<div class="d-flex {{ $sender === 'user' ? 'justify-content-end' : 'justify-content-start' }}">
    <div class="chat-bubble px-3 py-2 rounded-4 {{ $sender === 'user' ? 'bg-primary text-white' : 'bg-body-tertiary' }}">{{ $text }}</div>
</div>
