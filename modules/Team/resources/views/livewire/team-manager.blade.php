<div class="space-y-6">
    @if ($flashMessage)
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $flashMessage }}
        </div>
    @endif

    @if ($lastInviteUrl)
        <div class="rounded-xl border border-indigo-200 dark:border-indigo-800 bg-indigo-50/70 dark:bg-indigo-950/40 p-4 space-y-1">
            <p class="text-xs font-semibold uppercase text-indigo-700 dark:text-indigo-300">Invitation Link (Shown Once)</p>
            <p class="text-xs font-mono break-all text-zinc-900 dark:text-zinc-100">{{ $lastInviteUrl }}</p>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Your Workspaces</h2>
            <div class="space-y-2">
                @foreach ($workspaces as $ws)
                    <div class="flex items-center justify-between rounded-lg border p-3 {{ $ws->id === $current->id ? 'border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30' : 'border-zinc-200 dark:border-zinc-800' }}">
                        <div>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $ws->name }}</p>
                            <p class="text-xs text-zinc-500">{{ $ws->role->label() }}{{ $ws->isPersonal ? ' · Personal' : '' }}</p>
                        </div>
                        @if ($ws->id === $current->id)
                            <span class="rounded-full bg-indigo-600 px-2.5 py-0.5 text-xs font-medium text-white">Active</span>
                        @else
                            <flux:button type="button" size="sm" variant="ghost" wire:click="switchWorkspace('{{ $ws->publicId }}')">Switch</flux:button>
                        @endif
                    </div>
                @endforeach
            </div>

            <form wire:submit="createWorkspace" class="pt-3 border-t border-zinc-200 dark:border-zinc-800 flex gap-2">
                <div class="flex-1">
                    <flux:input wire:model="new_workspace_name" placeholder="New Team Workspace Name" required />
                </div>
                <flux:button type="submit" variant="primary">Create</flux:button>
            </form>
        </div>

        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Members of {{ $current->name }}</h2>

            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($members as $member)
                    @php $memberUser = $usersById->get($member->user_id); @endphp
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ $memberUser?->name ?? 'User #' . $member->user_id }}</p>
                            <p class="text-xs text-zinc-500">{{ $memberUser?->email }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full bg-zinc-100 dark:bg-zinc-800 px-2.5 py-0.5 text-xs font-medium">{{ $member->role->label() }}</span>
                            @if ($canManage && $member->role->value !== 'owner')
                                <flux:button type="button" size="xs" variant="danger" wire:click="removeMember({{ $member->user_id }})">Remove</flux:button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($canManage)
                <form wire:submit="sendInvite" class="pt-4 border-t border-zinc-200 dark:border-zinc-800 space-y-3">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Invite Teammate</h3>
                    <div class="grid gap-2 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <flux:input wire:model="invite_email" type="email" placeholder="teammate@joypurhost.com" required />
                        </div>
                        <flux:select wire:model="invite_role">
                            <option value="editor">Editor</option>
                            <option value="admin">Admin</option>
                            <option value="viewer">Viewer</option>
                        </flux:select>
                    </div>
                    <flux:button type="submit" variant="primary" size="sm">Generate Invite Link</flux:button>
                </form>
            @endif

            @if ($pendingInvites->isNotEmpty())
                <div class="pt-3 border-t border-zinc-200 dark:border-zinc-800 space-y-1">
                    <p class="text-xs font-semibold text-zinc-500">Pending Invitations ({{ $pendingInvites->count() }})</p>
                    @foreach ($pendingInvites as $inv)
                        <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $inv->email }} ({{ $inv->role->label() }}) · expires {{ $inv->expires_at->diffForHumans() }}</p>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
