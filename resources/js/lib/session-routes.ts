import { createContext, useContext } from 'react';
import { update as updateCourseSession } from '@/routes/course-sessions';
import { update as updateCourseAttendance } from '@/routes/course-sessions/attendance';
import { update as updateCourseNotes } from '@/routes/course-sessions/notes';
import { update as updateExamSession } from '@/routes/exam-sessions';
import { update as updateExamAttendance } from '@/routes/exam-sessions/attendance';
import { update as updateExamNotes } from '@/routes/exam-sessions/notes';
import { update as updateWorkshopSession } from '@/routes/workshop-sessions';
import { update as updateWorkshopAttendance } from '@/routes/workshop-sessions/attendance';
import { update as updateWorkshopNotes } from '@/routes/workshop-sessions/notes';

/**
 * Where the shared planning, call and homework components send their changes. Each offer (courses, exam
 * preparations…) provides its own endpoints, so a component never writes into another offer's sessions.
 */
export type SessionRoutes = {
    session: (id: number) => string;
    notes: (id: number) => string;
    attendance: (id: number) => string;
    /** Where students read the homework, named in the teacher's dialog. */
    homeworkPlace: string;
};

export const courseSessionRoutes: SessionRoutes = {
    session: (id) => updateCourseSession.url(id),
    notes: (id) => updateCourseNotes.url(id),
    attendance: (id) => updateCourseAttendance.url(id),
    homeworkPlace: 'l’onglet Devoirs de leur parcours',
};

export const examSessionRoutes: SessionRoutes = {
    session: (id) => updateExamSession.url(id),
    notes: (id) => updateExamNotes.url(id),
    attendance: (id) => updateExamAttendance.url(id),
    homeworkPlace: 'l’onglet Devoirs de leur prépa',
};

export const workshopSessionRoutes: SessionRoutes = {
    session: (id) => updateWorkshopSession.url(id),
    notes: (id) => updateWorkshopNotes.url(id),
    attendance: (id) => updateWorkshopAttendance.url(id),
    homeworkPlace: 'l’onglet Planning de leur atelier',
};

export const SessionRoutesContext =
    createContext<SessionRoutes>(courseSessionRoutes);

export function useSessionRoutes(): SessionRoutes {
    return useContext(SessionRoutesContext);
}
