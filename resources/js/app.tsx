import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import BlankLayout from '@/layouts/blank-layout';
import SettingsLayout from '@/layouts/settings/layout';
import HomeLayout from './layouts/home/home-layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name.startsWith('level-test/'):
            case name.startsWith('booking/'):
                return BlankLayout;
            case name.startsWith('home/'):
            case name === 'trials/create':
            case name === 'course-enrollments/create':
            case name === 'exam-enrollments/create':
            case name === 'workshop-enrollments/create':
            case name.startsWith('courses/'):
            case name.startsWith('workshops/'):
            case name.startsWith('textbooks/'):
            case name.startsWith('blog/'):
                return HomeLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
