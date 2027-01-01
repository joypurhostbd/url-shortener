<x-filament-panels::page>
    <div class="space-y-6" @if ($this->hasActiveDeployment) wire:poll.3s @endif>
        {{-- Live Repository Status Card --}}
        @php($status = $this->gitStatus)
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold">Repository Status</h2>
                    <p class="text-sm text-zinc-500">
                        Branch: <strong class="font-mono">{{ $status->branch }}</strong> ·
                        HEAD: <strong class="font-mono">{{ $status->shortHash }}</strong> ·
                        Working tree:
                        <span class="{{ $status->isDirty ? 'text-amber-600 font-semibold' : 'text-emerald-600 font-semibold' }}">
                            {{ $status->isDirty ? "Dirty ({$status->dirtyFileCount} modified)" : 'Clean' }}
                        </span>
                        @if ($status->behindCount !== null)
                            · Behind remote: <strong>{{ $status->behindCount }}</strong>
                        @endif
                    </p>
                    <p class="text-xs text-zinc-400 mt-1">{{ $status->commitMessage }} ({{ $status->commitAuthor }})</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-filament::button wire:click="testConnection" color="gray" wire:loading.attr="disabled">
                        Test Remote Connection
                    </x-filament::button>
                    <x-filament::button
                        wire:click="deployNow"
                        wire:confirm="Queue a Git deployment using the active strategy?"
                        color="primary"
                        wire:loading.attr="disabled"
                    >
                        Deploy Latest ({{ $branch }})
                    </x-filament::button>
                </div>
            </div>
        </div>

        {{-- Configuration & Pipeline Settings --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <form wire:submit="saveSettings" class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 space-y-4">
                <h2 class="text-base font-semibold">Git Deployment Settings</h2>

                <div class="flex items-center gap-3">
                    <input type="checkbox" id="git-enabled" wire:model="enabled" class="rounded border-zinc-300" />
                    <label for="git-enabled" class="text-sm font-medium">Enable Git Deployments (fail-closed when off)</label>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-zinc-500 mb-1">Repository URL (SSH or HTTPS)</label>
                        <input type="text" wire:model="repositoryUrl" placeholder="git@github.com:org/repository.git" class="w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-transparent px-3 py-2 text-sm font-mono" />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-zinc-500 mb-1">Target Branch</label>
                            <input type="text" wire:model="branch" class="w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-transparent px-3 py-2 text-sm font-mono" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-500 mb-1">Deployment Strategy</label>
                            <select wire:model="strategy" class="w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-2 text-sm">
                                <option value="in_place">In-Place Fast-Forward (Single Directory)</option>
                                <option value="atomic_symlink">Zero-Downtime Atomic Symlink (releases/ + shared/ + current)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-zinc-500 mb-1">Deployment Root (Read-Only from <code>SYSTEM_GIT_BASE_PATH</code>)</label>
                            <input type="text" value="{{ $this->basePath }}" readonly class="w-full rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 px-3 py-2 text-sm font-mono text-zinc-500" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-500 mb-1">Keep Releases</label>
                            <input type="number" min="2" max="20" wire:model="keepReleases" class="w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-transparent px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div class="grid gap-2 sm:grid-cols-2 pt-1 text-xs">
                        <label class="flex items-center gap-2"><input type="checkbox" wire:model="runComposer" /> Run <code>composer install --no-dev</code></label>
                        <label class="flex items-center gap-2"><input type="checkbox" wire:model="runNpmBuild" /> Run <code>npm ci &amp;&amp; npm run build</code></label>
                        <label class="flex items-center gap-2"><input type="checkbox" wire:model="runMigrations" /> Run <code>artisan migrate --force</code></label>
                        <label class="flex items-center gap-2"><input type="checkbox" wire:model="runOptimize" /> Run <code>artisan optimize</code></label>
                        <label class="flex items-center gap-2"><input type="checkbox" wire:model="runQueueRestart" /> Signal <code>artisan queue:restart</code></label>
                        <label class="flex items-center gap-2"><input type="checkbox" wire:model="autoDeploy" /> Enable Signed Push Webhook Auto-Deploy</label>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-medium text-zinc-500">
                                Webhook Secret ({{ $this->hasWebhookSecret ? 'Encrypted secret stored — enter new value to rotate' : 'Required for fail-closed webhook verification' }})
                            </label>
                            @if ($this->hasWebhookSecret)
                                <button type="button" wire:click="revokeWebhookSecret" wire:confirm="Revoke the stored webhook secret?" class="text-xs text-rose-600 hover:underline">Revoke</button>
                            @endif
                        </div>
                        <input type="password" wire:model="webhookSecret" placeholder="Leave blank to keep existing secret" class="w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-transparent px-3 py-2 text-sm" />
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <x-filament::button type="submit">Save Git Settings</x-filament::button>
                </div>
            </form>

            {{-- SSH Deploy Key & Webhook Endpoints --}}
            <div class="space-y-6">
                <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">SSH Deploy Key (Ed25519)</h2>
                        <x-filament::button wire:click="generateDeployKey" color="gray" size="sm">
                            Generate New Keypair
                        </x-filament::button>
                    </div>
                    @if ($this->publicKey !== '')
                        <p class="text-xs text-zinc-500">Fingerprint: <code class="font-mono">{{ $this->keyFingerprint }}</code></p>
                        <textarea readonly rows="3" class="w-full rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-950 p-2 text-xs font-mono">{{ $this->publicKey }}</textarea>
                        <p class="text-xs text-zinc-500">Private key is stored strictly at rest with <code>0600</code> permissions inside private storage and is never displayed.</p>
                    @else
                        <p class="text-xs text-zinc-500">No managed deploy key generated yet. Click <strong>Generate New Keypair</strong> to create an Ed25519 keypair for private repository access.</p>
                    @endif
                </div>

                <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 space-y-3">
                    <h2 class="text-base font-semibold">Push Webhook Endpoints (Stateless &amp; Fail-Closed)</h2>
                    <div class="text-xs space-y-2">
                        <div>
                            <span class="font-medium text-zinc-500">GitHub (<code>X-Hub-Signature-256</code> + <code>X-GitHub-Event: push</code>):</span>
                            <code class="block mt-1 rounded bg-zinc-100 dark:bg-zinc-800 px-2.5 py-1.5 font-mono break-all">{{ $this->githubWebhookUrl }}</code>
                        </div>
                        <div>
                            <span class="font-medium text-zinc-500">GitLab (<code>X-Gitlab-Token</code> + <code>X-Gitlab-Event: Push Hook</code>):</span>
                            <code class="block mt-1 rounded bg-zinc-100 dark:bg-zinc-800 px-2.5 py-1.5 font-mono break-all">{{ $this->gitlabWebhookUrl }}</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Deployment History & Live Step Logs --}}
        @php($latestActiveId = $this->latestActiveDeploymentId)
        @php($selected = $this->selectedDeployment)
        <div class="grid gap-6 lg:grid-cols-5">
            <div class="lg:col-span-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 overflow-x-auto">
                <div class="px-5 py-3 border-b border-zinc-200 dark:border-zinc-800 font-semibold text-sm">Recent Git Deployments</div>
                <table class="w-full text-sm">
                    <thead class="bg-zinc-50 dark:bg-zinc-800/60 text-left text-xs uppercase text-zinc-500">
                        <tr>
                            <th class="px-4 py-2.5">Commit</th>
                            <th class="px-4 py-2.5">Trigger / Actor</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Duration</th>
                            <th class="px-4 py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($this->recentDeployments as $dep)
                            <tr class="{{ $selectedDeploymentId === $dep->id ? 'bg-indigo-50/50 dark:bg-indigo-950/30' : '' }}">
                                <td class="px-4 py-2.5">
                                    <div class="font-mono text-xs font-semibold">{{ $dep->shortToCommit() }} <span class="text-zinc-400">({{ $dep->branch }})</span></div>
                                    <div class="text-xs text-zinc-500 truncate max-w-xs">{{ $dep->commit_message ?? $dep->failure_message ?? 'Queued' }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-xs">
                                    <div>{{ $dep->trigger_type->value }} · <span class="text-zinc-400">{{ $dep->strategy->value }}</span></div>
                                    <div class="text-zinc-400">{{ $dep->triggeredBy?->name ?? 'System' }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-xs font-semibold uppercase">{{ $dep->status->label() }}</td>
                                <td class="px-4 py-2.5 text-xs text-zinc-500">{{ $dep->duration_seconds !== null ? $dep->duration_seconds.'s' : '—' }}</td>
                                <td class="px-4 py-2.5 text-right space-x-2 whitespace-nowrap">
                                    <button type="button" wire:click="selectDeployment({{ $dep->id }})" class="text-xs font-medium text-indigo-600 hover:underline">Logs</button>
                                    @if ($dep->status->value === 'active' && $dep->to_commit !== null && $dep->id !== $latestActiveId)
                                        <button
                                            type="button"
                                            wire:click="rollbackTo({{ $dep->id }})"
                                            wire:confirm="Roll back application to commit {{ $dep->shortToCommit() }}?"
                                            class="text-xs font-medium text-amber-600 hover:underline"
                                        >
                                            Rollback
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-xs text-zinc-500">No Git deployments recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="lg:col-span-2 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-5 space-y-3">
                <h3 class="font-semibold text-sm">
                    Step Execution Log
                    @if ($selected)
                        <span class="font-mono text-xs text-zinc-400">#{{ $selected->shortToCommit() }}</span>
                    @endif
                </h3>

                @if ($selected)
                    @if ($selected->failure_message)
                        <div class="rounded-lg border border-rose-200 bg-rose-50 dark:bg-rose-950/30 p-3 text-xs text-rose-700 dark:text-rose-300">
                            {{ $selected->failure_message }}
                        </div>
                    @endif
                    <div class="space-y-2 max-h-96 overflow-y-auto">
                        @forelse ($selected->steps as $step)
                            <div class="rounded-lg border border-zinc-200 dark:border-zinc-800 p-3 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold">{{ $step->step_order }}. {{ $step->step_name }}</span>
                                    <span class="uppercase font-mono text-[10px] {{ $step->status->value === 'succeeded' ? 'text-emerald-600' : ($step->status->value === 'failed' ? 'text-rose-600' : 'text-amber-600') }}">
                                        {{ $step->status->value }} {{ $step->duration_ms !== null ? "({$step->duration_ms}ms)" : '' }}
                                    </span>
                                </div>
                                @if ($step->output_log)
                                    <pre class="rounded bg-zinc-950 text-zinc-100 p-2 text-[11px] overflow-x-auto whitespace-pre-wrap">{{ $step->output_log }}</pre>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-zinc-500">Waiting for worker to pick up deployment steps…</p>
                        @endforelse
                    </div>
                @else
                    <p class="text-xs text-zinc-500">Select a deployment to inspect its step logs.</p>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
