{{-- Plain CSS: the panel ships precompiled styles, so new utility classes would not exist. --}}
<style>
    .chat-box { display: flex; flex-direction: column; min-height: 0; border: 1px solid rgb(127 127 127 / .25); border-radius: .75rem; }
    .chat-list { overflow-y: auto; padding: .5rem; }
    .chat-contact { display: flex; width: 100%; align-items: center; gap: .5rem; padding: .5rem .75rem; border-radius: .5rem; text-align: start; font-size: .875rem; }
    .chat-contact:hover { background: rgb(127 127 127 / .12); }
    .chat-contact[aria-current="true"] { background: rgb(59 130 246 / .18); font-weight: 600; }
    .chat-name { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .chat-dot { flex: none; width: .6rem; height: .6rem; border-radius: 50%; background: rgb(161 161 170 / .5); }
    .chat-dot.online { background: rgb(34 197 94); }
    .chat-unread { min-width: 1.25rem; padding: 0 .35rem; border-radius: 1rem; background: rgb(37 99 235); color: #fff; font-size: .75rem; text-align: center; }
    .chat-header { padding: .75rem 1rem; border-bottom: 1px solid rgb(127 127 127 / .25); font-weight: 600; }
    .chat-messages { flex: 1; overflow-y: auto; display: flex; flex-direction: column; gap: .5rem; padding: 1rem; }
    .chat-message { align-self: flex-start; max-width: min(34rem, 85%); padding: .5rem .75rem; border-radius: .75rem; background: rgb(127 127 127 / .14); font-size: .875rem; }
    .chat-message.mine { align-self: flex-end; background: rgb(59 130 246 / .22); }
    .chat-body { white-space: pre-wrap; overflow-wrap: anywhere; }
    .chat-meta { opacity: .65; font-size: .7rem; }
    .chat-form { display: flex; gap: .5rem; align-items: flex-end; padding: .75rem; border-top: 1px solid rgb(127 127 127 / .25); }
    .chat-form textarea { flex: 1; resize: none; border-radius: .5rem; border: 1px solid rgb(127 127 127 / .4); background: transparent; padding: .5rem .75rem; font-size: .875rem; }
    .chat-error { padding: 0 .75rem .5rem; color: rgb(220 38 38); font-size: .8rem; }
</style>
