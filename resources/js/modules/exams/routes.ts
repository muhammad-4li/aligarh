import type { RouteRecordRaw } from 'vue-router'

export const examRoutes: RouteRecordRaw[] = [
  {
    path: 'exams',
    name: 'exams',
    component: () => import('./pages/ExamsPage.vue'),
    meta: { title: 'Exams', permission: 'exam.index' },
  },
  {
    path: 'results',
    name: 'results',
    component: () => import('./pages/ResultsPage.vue'),
    meta: { title: 'Results', permission: 'manage-result.index' },
  },
  {
    path: 'results/:exam(\\d+)/subjects/:subject(\\d+)',
    name: 'result-marks',
    component: () => import('./pages/MarksSheetPage.vue'),
    props: (route) => ({ examId: Number(route.params.exam), subjectId: Number(route.params.subject) }),
    meta: { title: 'Enter marks', permission: ['manage-result.make', 'manage-result.bulk.store'], navName: 'results' },
  },
  {
    path: 'results/:exam(\\d+)/classes/:class(\\d+)',
    name: 'result-class-marks',
    component: () => import('./pages/ClassMarksPage.vue'),
    props: (route) => ({ examId: Number(route.params.exam), classId: Number(route.params.class) }),
    meta: { title: 'Class marks', permission: ['manage-result.make', 'manage-result.bulk.store'], navName: 'results' },
  },
  {
    path: 'exam-reports',
    name: 'exam-reports',
    component: () => import('./pages/ExamReportsPage.vue'),
    meta: { title: 'Exam reports', permission: 'exam-reports.index' },
  },
  {
    path: 'quizzes',
    name: 'quizzes',
    component: () => import('./pages/QuizzesPage.vue'),
    meta: { title: 'Quizzes', permission: 'quizzes.index' },
  },
  {
    path: 'quizzes/:id',
    name: 'quiz-marks',
    component: () => import('./pages/QuizMarksPage.vue'),
    props: true,
    meta: { title: 'Quiz marks', permission: 'quizresult.index', navName: 'quizzes' },
  },
]
