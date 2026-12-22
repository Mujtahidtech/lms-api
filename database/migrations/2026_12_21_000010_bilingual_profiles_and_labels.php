<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every role's data can be written in Arabic and English, except the name (one field).
 * Existing single-language values move to the "_ar" column.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Each step is skipped when already done, so a database that still has older
        // "_en" columns (or a half-run of this migration) can be migrated safely.
        if (Schema::hasColumn('users', 'governorate') && ! Schema::hasColumn('users', 'governorate_ar')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->renameColumn('governorate', 'governorate_ar');
            });
        }
        if (! Schema::hasColumn('users', 'governorate_en')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('governorate_en', 100)->nullable();
            });
        }

        if (Schema::hasColumn('centers', 'address') && ! Schema::hasColumn('centers', 'address_ar')) {
            Schema::table('centers', function (Blueprint $table): void {
                $table->renameColumn('address', 'address_ar');
            });
        }
        if (! Schema::hasColumn('centers', 'address_en')) {
            Schema::table('centers', function (Blueprint $table): void {
                $table->string('address_en')->nullable();
            });
        }

        if (Schema::hasColumn('centers', 'grade_levels') && ! Schema::hasColumn('centers', 'grade_levels_ar')) {
            Schema::table('centers', function (Blueprint $table): void {
                $table->renameColumn('grade_levels', 'grade_levels_ar');
            });
        }
        if (! Schema::hasColumn('centers', 'grade_levels_en')) {
            Schema::table('centers', function (Blueprint $table): void {
                $table->json('grade_levels_en')->nullable();
            });
        }

        if (Schema::hasColumn('teachers', 'subject') && ! Schema::hasColumn('teachers', 'subject_ar')) {
            Schema::table('teachers', function (Blueprint $table): void {
                $table->renameColumn('subject', 'subject_ar');
            });
        }
        if (! Schema::hasColumn('teachers', 'subject_en')) {
            Schema::table('teachers', function (Blueprint $table): void {
                $table->string('subject_en')->nullable();
            });
        }

        if (Schema::hasColumn('teachers', 'grade_levels') && ! Schema::hasColumn('teachers', 'grade_levels_ar')) {
            Schema::table('teachers', function (Blueprint $table): void {
                $table->renameColumn('grade_levels', 'grade_levels_ar');
            });
        }
        if (! Schema::hasColumn('teachers', 'grade_levels_en')) {
            Schema::table('teachers', function (Blueprint $table): void {
                $table->json('grade_levels_en')->nullable();
            });
        }

        if (Schema::hasColumn('courses', 'grade_level') && ! Schema::hasColumn('courses', 'grade_level_ar')) {
            Schema::table('courses', function (Blueprint $table): void {
                $table->renameColumn('grade_level', 'grade_level_ar');
            });
        }
        if (! Schema::hasColumn('courses', 'grade_level_en')) {
            Schema::table('courses', function (Blueprint $table): void {
                $table->string('grade_level_en', 100)->nullable();
            });
        }

        if (Schema::hasColumn('groups', 'grade_level') && ! Schema::hasColumn('groups', 'grade_level_ar')) {
            Schema::table('groups', function (Blueprint $table): void {
                $table->renameColumn('grade_level', 'grade_level_ar');
            });
        }
        if (! Schema::hasColumn('groups', 'grade_level_en')) {
            Schema::table('groups', function (Blueprint $table): void {
                $table->string('grade_level_en', 100)->nullable();
            });
        }

        if (Schema::hasColumn('question_banks', 'subject') && ! Schema::hasColumn('question_banks', 'subject_ar')) {
            Schema::table('question_banks', function (Blueprint $table): void {
                $table->renameColumn('subject', 'subject_ar');
            });
        }
        if (! Schema::hasColumn('question_banks', 'subject_en')) {
            Schema::table('question_banks', function (Blueprint $table): void {
                $table->string('subject_en', 120)->nullable();
            });
        }

        if (Schema::hasColumn('live_sessions', 'title') && ! Schema::hasColumn('live_sessions', 'title_ar')) {
            Schema::table('live_sessions', function (Blueprint $table): void {
                $table->renameColumn('title', 'title_ar');
            });
        }
        if (! Schema::hasColumn('live_sessions', 'title_en')) {
            Schema::table('live_sessions', function (Blueprint $table): void {
                $table->string('title_en')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('live_sessions', function (Blueprint $table): void {
            $table->dropColumn('title_en');
        });
        Schema::table('live_sessions', function (Blueprint $table): void {
            $table->renameColumn('title_ar', 'title');
        });

        Schema::table('question_banks', function (Blueprint $table): void {
            $table->dropColumn('subject_en');
        });
        Schema::table('question_banks', function (Blueprint $table): void {
            $table->renameColumn('subject_ar', 'subject');
        });

        Schema::table('groups', function (Blueprint $table): void {
            $table->dropColumn('grade_level_en');
        });
        Schema::table('groups', function (Blueprint $table): void {
            $table->renameColumn('grade_level_ar', 'grade_level');
        });

        Schema::table('courses', function (Blueprint $table): void {
            $table->dropColumn('grade_level_en');
        });
        Schema::table('courses', function (Blueprint $table): void {
            $table->renameColumn('grade_level_ar', 'grade_level');
        });

        Schema::table('teachers', function (Blueprint $table): void {
            $table->dropColumn(['subject_en', 'grade_levels_en']);
        });
        Schema::table('teachers', function (Blueprint $table): void {
            $table->renameColumn('subject_ar', 'subject');
            $table->renameColumn('grade_levels_ar', 'grade_levels');
        });

        Schema::table('centers', function (Blueprint $table): void {
            $table->dropColumn(['address_en', 'grade_levels_en']);
        });
        Schema::table('centers', function (Blueprint $table): void {
            $table->renameColumn('address_ar', 'address');
            $table->renameColumn('grade_levels_ar', 'grade_levels');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('governorate_en');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('governorate_ar', 'governorate');
        });
    }
};
