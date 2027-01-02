<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add missing composite and lookup indexes (SQLite + MariaDB/MySQL compatible)
        if (Schema::hasTable('analytics_hits')) {
            Schema::table('analytics_hits', static function (Blueprint $table): void {
                $table->index(['subject_type', 'subject_id', 'is_bot', 'clicked_at'], 'idx_analytics_hits_subject_bot_time');
            });
        }

        if (Schema::hasTable('links')) {
            Schema::table('links', static function (Blueprint $table): void {
                $table->index('expires_at', 'idx_links_expires_at');
                $table->index(['user_id', 'status'], 'idx_links_user_status');
                $table->index(['workspace_id', 'status'], 'idx_links_workspace_status');
            });
        }

        if (Schema::hasTable('subscriptions')) {
            Schema::table('subscriptions', static function (Blueprint $table): void {
                $table->index(['workspace_id', 'status'], 'idx_subscriptions_workspace_status');
            });
        }

        if (Schema::hasTable('payment_transactions')) {
            Schema::table('payment_transactions', static function (Blueprint $table): void {
                $table->index(['gateway', 'status'], 'idx_payment_tx_gateway_status');
                $table->index('bank_reference', 'idx_payment_tx_bank_ref');
            });
        }

        if (Schema::hasTable('webhook_deliveries')) {
            Schema::table('webhook_deliveries', static function (Blueprint $table): void {
                $table->index(['webhook_endpoint_id', 'id'], 'idx_webhook_deliveries_endpoint_id');
            });
        }

        if (Schema::hasTable('slack_installations')) {
            Schema::table('slack_installations', static function (Blueprint $table): void {
                $table->index('default_domain_id', 'idx_slack_installations_default_domain');
                $table->index(['user_id', 'id'], 'idx_slack_installations_user_id');
            });
        }

        if (Schema::hasTable('cms_blog_posts')) {
            Schema::table('cms_blog_posts', static function (Blueprint $table): void {
                $table->index(['status', 'published_at'], 'idx_cms_blog_posts_status_published');
                $table->index(['category_id', 'status', 'published_at'], 'idx_cms_blog_posts_cat_status_pub');
            });
        }

        if (Schema::hasTable('cms_help_articles')) {
            Schema::table('cms_help_articles', static function (Blueprint $table): void {
                $table->index(['category_id', 'is_published', 'sort_order'], 'idx_cms_help_cat_pub_sort');
            });
        }

        if (Schema::hasTable('bio_blocks')) {
            Schema::table('bio_blocks', static function (Blueprint $table): void {
                $table->index(['bio_page_id', 'is_active', 'sort_order'], 'idx_bio_blocks_page_active_sort');
            });
        }

        if (Schema::hasTable('ai_usage_logs')) {
            Schema::table('ai_usage_logs', static function (Blueprint $table): void {
                $table->index(['user_id', 'id'], 'idx_ai_usage_logs_user_id');
            });
        }

        if (Schema::hasTable('workspace_invitations')) {
            Schema::table('workspace_invitations', static function (Blueprint $table): void {
                $table->index(['workspace_id', 'accepted_at', 'expires_at'], 'idx_ws_invitations_pending');
            });
        }

        // 2. Enforce missing foreign keys & protect financial audit tables on MariaDB / MySQL
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        if (Schema::hasTable('subscriptions') && Schema::hasTable('users')) {
            Schema::table('subscriptions', static function (Blueprint $table): void {
                $table->dropForeign(['user_id']);
                $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
                if (Schema::hasTable('workspaces')) {
                    $table->foreign('workspace_id')->references('id')->on('workspaces')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('invoices') && Schema::hasTable('users')) {
            Schema::table('invoices', static function (Blueprint $table): void {
                $table->dropForeign(['user_id']);
                $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
                if (Schema::hasTable('workspaces')) {
                    $table->foreign('workspace_id')->references('id')->on('workspaces')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('payment_transactions') && Schema::hasTable('users') && Schema::hasTable('invoices')) {
            Schema::table('payment_transactions', static function (Blueprint $table): void {
                $table->dropForeign(['user_id']);
                $table->dropForeign(['invoice_id']);
                $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
                $table->foreign('invoice_id')->references('id')->on('invoices')->restrictOnDelete();
            });
        }

        if (Schema::hasTable('ai_credit_ledgers') && Schema::hasTable('workspaces')) {
            Schema::table('ai_credit_ledgers', static function (Blueprint $table): void {
                $table->foreign('workspace_id')->references('id')->on('workspaces')->nullOnDelete();
            });
        }

        if (Schema::hasTable('ai_usage_logs') && Schema::hasTable('workspaces')) {
            Schema::table('ai_usage_logs', static function (Blueprint $table): void {
                $table->foreign('workspace_id')->references('id')->on('workspaces')->nullOnDelete();
            });
        }

        if (Schema::hasTable('webhook_endpoints') && Schema::hasTable('workspaces')) {
            Schema::table('webhook_endpoints', static function (Blueprint $table): void {
                $table->foreign('workspace_id')->references('id')->on('workspaces')->nullOnDelete();
            });
        }

        if (Schema::hasTable('slack_installations') && Schema::hasTable('workspaces') && Schema::hasTable('domains')) {
            Schema::table('slack_installations', static function (Blueprint $table): void {
                $table->foreign('workspace_id')->references('id')->on('workspaces')->nullOnDelete();
                $table->foreign('default_domain_id')->references('id')->on('domains')->nullOnDelete();
            });
        }

        if (Schema::hasTable('links') && Schema::hasTable('splash_pages')) {
            Schema::table('links', static function (Blueprint $table): void {
                $table->foreign('splash_page_id')->references('id')->on('splash_pages')->nullOnDelete();
            });
        }

        if (Schema::hasTable('link_pixels') && Schema::hasTable('pixels')) {
            Schema::table('link_pixels', static function (Blueprint $table): void {
                $table->foreign('pixel_id')->references('id')->on('pixels')->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('campaign_links') && Schema::hasTable('links')) {
            Schema::table('campaign_links', static function (Blueprint $table): void {
                $table->foreign('link_id')->references('id')->on('links')->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('qr_codes') && Schema::hasTable('links')) {
            Schema::table('qr_codes', static function (Blueprint $table): void {
                $table->foreign('link_id')->references('id')->on('links')->nullOnDelete();
            });
        }

        if (Schema::hasTable('translations') && Schema::hasTable('languages')) {
            Schema::table('translations', static function (Blueprint $table): void {
                $table->foreign('language_code')->references('code')->on('languages')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            if (Schema::hasTable('translations')) {
                Schema::table('translations', static fn (Blueprint $t) => $t->dropForeign(['language_code']));
            }
            if (Schema::hasTable('qr_codes')) {
                Schema::table('qr_codes', static fn (Blueprint $t) => $t->dropForeign(['link_id']));
            }
            if (Schema::hasTable('campaign_links')) {
                Schema::table('campaign_links', static fn (Blueprint $t) => $t->dropForeign(['link_id']));
            }
            if (Schema::hasTable('link_pixels')) {
                Schema::table('link_pixels', static fn (Blueprint $t) => $t->dropForeign(['pixel_id']));
            }
            if (Schema::hasTable('links')) {
                Schema::table('links', static fn (Blueprint $t) => $t->dropForeign(['splash_page_id']));
            }
            if (Schema::hasTable('slack_installations')) {
                Schema::table('slack_installations', static function (Blueprint $t): void {
                    $t->dropForeign(['workspace_id']);
                    $t->dropForeign(['default_domain_id']);
                });
            }
            if (Schema::hasTable('webhook_endpoints')) {
                Schema::table('webhook_endpoints', static fn (Blueprint $t) => $t->dropForeign(['workspace_id']));
            }
            if (Schema::hasTable('ai_usage_logs')) {
                Schema::table('ai_usage_logs', static fn (Blueprint $t) => $t->dropForeign(['workspace_id']));
            }
            if (Schema::hasTable('ai_credit_ledgers')) {
                Schema::table('ai_credit_ledgers', static fn (Blueprint $t) => $t->dropForeign(['workspace_id']));
            }
            if (Schema::hasTable('payment_transactions')) {
                Schema::table('payment_transactions', static function (Blueprint $t): void {
                    $t->dropForeign(['user_id']);
                    $t->dropForeign(['invoice_id']);
                    $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                    $t->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();
                });
            }
            if (Schema::hasTable('invoices')) {
                Schema::table('invoices', static function (Blueprint $t): void {
                    $t->dropForeign(['user_id']);
                    $t->dropForeign(['workspace_id']);
                    $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                });
            }
            if (Schema::hasTable('subscriptions')) {
                Schema::table('subscriptions', static function (Blueprint $t): void {
                    $t->dropForeign(['user_id']);
                    $t->dropForeign(['workspace_id']);
                    $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                });
            }
        }

        $drops = [
            'workspace_invitations' => ['idx_ws_invitations_pending'],
            'ai_usage_logs' => ['idx_ai_usage_logs_user_id'],
            'bio_blocks' => ['idx_bio_blocks_page_active_sort'],
            'cms_help_articles' => ['idx_cms_help_cat_pub_sort'],
            'cms_blog_posts' => ['idx_cms_blog_posts_status_published', 'idx_cms_blog_posts_cat_status_pub'],
            'slack_installations' => ['idx_slack_installations_default_domain', 'idx_slack_installations_user_id'],
            'webhook_deliveries' => ['idx_webhook_deliveries_endpoint_id'],
            'payment_transactions' => ['idx_payment_tx_gateway_status', 'idx_payment_tx_bank_ref'],
            'subscriptions' => ['idx_subscriptions_workspace_status'],
            'links' => ['idx_links_expires_at', 'idx_links_user_status', 'idx_links_workspace_status'],
            'analytics_hits' => ['idx_analytics_hits_subject_bot_time'],
        ];

        foreach ($drops as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, static function (Blueprint $table) use ($indexes): void {
                foreach ($indexes as $index) {
                    $table->dropIndex($index);
                }
            });
        }
    }
};
