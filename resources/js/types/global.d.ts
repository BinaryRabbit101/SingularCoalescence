import type { Auth } from '@/types/auth';
import type { Findable } from '@/types/toys';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            // Shared by HandleInertiaRequests from the session.
            flash: {
                success: string | null;
                error: string | null;
            };
            // The toys switch, config('story.toys').
            storyToys: boolean;
            // Barnabas's collection; only sent while storyToys is on.
            collection?: { cases: Findable[] };
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
