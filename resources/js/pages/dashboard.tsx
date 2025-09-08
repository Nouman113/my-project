import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Progress } from '@/components/ui/progress';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import {
  BarChart,
  Bar,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  ResponsiveContainer,
  PieChart,
  Pie,
  Cell,
} from 'recharts';
import {
  Globe,
  FileText,
  Languages,
  CheckCircle,
  Clock,
  AlertTriangle,
  TrendingUp,
  Users,
  Calendar,
  Plus,
} from 'lucide-react';

interface Language {
  id: number;
  code: string;
  name: string;
  native_name: string;
}

interface User {
  id: number;
  name: string;
  email: string;
}

interface TranslationProject {
  id: number;
  name: string;
  description: string;
  source_language: Language;
  target_languages: Language[];
  status: 'active' | 'completed' | 'paused';
  completion_percentage: number;
  deadline?: string;
  created_at: string;
  total_keys: number;
  translated_keys: number;
}

interface RecentActivity {
  id: number;
  type: 'project_created' | 'translation_completed' | 'translation_approved' | 'key_added';
  description: string;
  user: User;
  project?: TranslationProject;
  created_at: string;
}

interface DashboardStats {
  total_projects: number;
  active_projects: number;
  completed_projects: number;
  total_languages: number;
  total_keys: number;
  total_translations: number;
  pending_reviews: number;
  overall_completion: number;
}

interface Props {
  stats: DashboardStats;
  recent_projects: TranslationProject[];
  recent_activity: RecentActivity[];
  completion_by_language: Array<{
    language: string;
    completed: number;
    total: number;
    percentage: number;
  }>;
  monthly_progress: Array<{
    month: string;
    translations: number;
    approvals: number;
  }>;
}

const statusColors = {
  active: 'bg-green-100 text-green-800',
  completed: 'bg-blue-100 text-blue-800',
  paused: 'bg-yellow-100 text-yellow-800',
};

const activityIcons = {
  project_created: FileText,
  translation_completed: CheckCircle,
  translation_approved: CheckCircle,
  key_added: Plus,
};

const COLORS = ['#0088FE', '#00C49F', '#FFBB28', '#FF8042', '#8884D8'];

export default function Dashboard({ 
  stats, 
  recent_projects, 
  recent_activity, 
  completion_by_language,
  monthly_progress 
}: Props) {
  const getStatusColor = (status: string) => {
    return statusColors[status as keyof typeof statusColors] || 'bg-gray-100 text-gray-800';
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
    });
  };

  const getActivityIcon = (type: string) => {
    const IconComponent = activityIcons[type as keyof typeof activityIcons] || FileText;
    return <IconComponent className="h-4 w-4" />;
  };

  return (
    <AppLayout>
      <Head title="Dashboard - Translation Management" />
      
      <div className="space-y-6">
        {/* Header */}
        <div className="flex items-center justify-between">
          <div>
            <h1 className="text-3xl font-bold tracking-tight">Dashboard</h1>
            <p className="text-muted-foreground">
              Overview of your translation management system
            </p>
          </div>
          <div className="flex gap-2">
            <Link href="/translation-projects/create">
              <Button>
                <Plus className="mr-2 h-4 w-4" />
                New Project
              </Button>
            </Link>
          </div>
        </div>

        {/* Stats Cards */}
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          <Card>
            <CardContent className="p-6">
              <div className="flex items-center gap-4">
                <div className="p-2 bg-blue-100 rounded-lg">
                  <FileText className="h-6 w-6 text-blue-600" />
                </div>
                <div>
                  <div className="text-2xl font-bold">{stats.total_projects}</div>
                  <p className="text-sm text-muted-foreground">Total Projects</p>
                  <p className="text-xs text-green-600">
                    {stats.active_projects} active
                  </p>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardContent className="p-6">
              <div className="flex items-center gap-4">
                <div className="p-2 bg-green-100 rounded-lg">
                  <Globe className="h-6 w-6 text-green-600" />
                </div>
                <div>
                  <div className="text-2xl font-bold">{stats.total_languages}</div>
                  <p className="text-sm text-muted-foreground">Languages</p>
                  <p className="text-xs text-muted-foreground">
                    Available for translation
                  </p>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardContent className="p-6">
              <div className="flex items-center gap-4">
                <div className="p-2 bg-purple-100 rounded-lg">
                  <Languages className="h-6 w-6 text-purple-600" />
                </div>
                <div>
                  <div className="text-2xl font-bold">{stats.total_translations}</div>
                  <p className="text-sm text-muted-foreground">Translations</p>
                  <p className="text-xs text-muted-foreground">
                    {stats.total_keys} keys total
                  </p>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardContent className="p-6">
              <div className="flex items-center gap-4">
                <div className="p-2 bg-yellow-100 rounded-lg">
                  <Clock className="h-6 w-6 text-yellow-600" />
                </div>
                <div>
                  <div className="text-2xl font-bold">{stats.pending_reviews}</div>
                  <p className="text-sm text-muted-foreground">Pending Reviews</p>
                  <p className="text-xs text-muted-foreground">
                    Awaiting approval
                  </p>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>

        {/* Overall Progress */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <TrendingUp className="h-5 w-5" />
              Overall Progress
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="space-y-4">
              <div className="flex items-center justify-between">
                <span className="text-sm font-medium">Translation Completion</span>
                <span className="text-sm text-muted-foreground">{stats.overall_completion}%</span>
              </div>
              <Progress value={stats.overall_completion} className="h-2" />
              <div className="grid grid-cols-3 gap-4 text-center">
                <div>
                  <div className="text-lg font-semibold text-green-600">{stats.completed_projects}</div>
                  <p className="text-xs text-muted-foreground">Completed</p>
                </div>
                <div>
                  <div className="text-lg font-semibold text-blue-600">{stats.active_projects}</div>
                  <p className="text-xs text-muted-foreground">In Progress</p>
                </div>
                <div>
                  <div className="text-lg font-semibold text-yellow-600">
                    {stats.total_projects - stats.completed_projects - stats.active_projects}
                  </div>
                  <p className="text-xs text-muted-foreground">Paused</p>
                </div>
              </div>
            </div>
          </CardContent>
        </Card>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          {/* Monthly Progress Chart */}
          <Card>
            <CardHeader>
              <CardTitle>Monthly Progress</CardTitle>
            </CardHeader>
            <CardContent>
              <ResponsiveContainer width="100%" height={300}>
                <BarChart data={monthly_progress}>
                  <CartesianGrid strokeDasharray="3 3" />
                  <XAxis dataKey="month" />
                  <YAxis />
                  <Tooltip />
                  <Bar dataKey="translations" fill="#8884d8" name="Translations" />
                  <Bar dataKey="approvals" fill="#82ca9d" name="Approvals" />
                </BarChart>
              </ResponsiveContainer>
            </CardContent>
          </Card>

          {/* Completion by Language */}
          <Card>
            <CardHeader>
              <CardTitle>Completion by Language</CardTitle>
            </CardHeader>
            <CardContent>
              <div className="space-y-4">
                {completion_by_language.slice(0, 5).map((item, index) => (
                  <div key={item.language} className="space-y-2">
                    <div className="flex items-center justify-between">
                      <span className="text-sm font-medium">{item.language}</span>
                      <span className="text-sm text-muted-foreground">
                        {item.completed}/{item.total} ({item.percentage}%)
                      </span>
                    </div>
                    <Progress value={item.percentage} className="h-2" />
                  </div>
                ))}
              </div>
            </CardContent>
          </Card>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          {/* Recent Projects */}
          <Card>
            <CardHeader>
              <div className="flex items-center justify-between">
                <CardTitle>Recent Projects</CardTitle>
                <Link href="/translation-projects">
                  <Button variant="outline" size="sm">View All</Button>
                </Link>
              </div>
            </CardHeader>
            <CardContent className="p-0">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Project</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>Progress</TableHead>
                    <TableHead>Deadline</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {recent_projects.length === 0 ? (
                    <TableRow>
                      <TableCell colSpan={4} className="text-center py-8">
                        <div className="text-muted-foreground">
                          No projects yet.
                          <Link href="/translation-projects/create">
                            <Button variant="link" className="ml-1 p-0 h-auto">
                              Create your first project
                            </Button>
                          </Link>
                        </div>
                      </TableCell>
                    </TableRow>
                  ) : (
                    recent_projects.slice(0, 5).map((project) => (
                      <TableRow key={project.id}>
                        <TableCell>
                          <Link href={`/translation-projects/${project.id}`}>
                            <div className="font-medium hover:underline">{project.name}</div>
                            <div className="text-sm text-muted-foreground">
                              {project.target_languages.length} languages
                            </div>
                          </Link>
                        </TableCell>
                        <TableCell>
                          <Badge className={getStatusColor(project.status)}>
                            {project.status.charAt(0).toUpperCase() + project.status.slice(1)}
                          </Badge>
                        </TableCell>
                        <TableCell>
                          <div className="flex items-center gap-2">
                            <div className="w-16 bg-gray-200 rounded-full h-2">
                              <div 
                                className="bg-primary h-2 rounded-full" 
                                style={{ width: `${project.completion_percentage}%` }}
                              />
                            </div>
                            <span className="text-xs text-muted-foreground">
                              {project.completion_percentage}%
                            </span>
                          </div>
                        </TableCell>
                        <TableCell className="text-sm text-muted-foreground">
                          {project.deadline ? (
                            <div className="flex items-center gap-1">
                              <Calendar className="h-3 w-3" />
                              {formatDate(project.deadline)}
                            </div>
                          ) : (
                            'No deadline'
                          )}
                        </TableCell>
                      </TableRow>
                    ))
                  )}
                </TableBody>
              </Table>
            </CardContent>
          </Card>

          {/* Recent Activity */}
          <Card>
            <CardHeader>
              <CardTitle>Recent Activity</CardTitle>
            </CardHeader>
            <CardContent>
              <div className="space-y-4">
                {recent_activity.length === 0 ? (
                  <div className="text-center py-8 text-muted-foreground">
                    No recent activity
                  </div>
                ) : (
                  recent_activity.slice(0, 8).map((activity) => (
                    <div key={activity.id} className="flex items-start gap-3">
                      <div className="p-1 bg-muted rounded">
                        {getActivityIcon(activity.type)}
                      </div>
                      <div className="flex-1 space-y-1">
                        <p className="text-sm">{activity.description}</p>
                        <div className="flex items-center gap-2 text-xs text-muted-foreground">
                          <Users className="h-3 w-3" />
                          {activity.user.name}
                          <span>•</span>
                          {formatDate(activity.created_at)}
                        </div>
                      </div>
                    </div>
                  ))
                )}
              </div>
            </CardContent>
          </Card>
        </div>

        {/* Quick Actions */}
        <Card>
          <CardHeader>
            <CardTitle>Quick Actions</CardTitle>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              <Link href="/translation-projects/create">
                <Button variant="outline" className="w-full justify-start h-auto p-4">
                  <div className="flex items-center gap-3">
                    <div className="p-2 bg-blue-100 rounded">
                      <Plus className="h-4 w-4 text-blue-600" />
                    </div>
                    <div className="text-left">
                      <div className="font-medium">New Project</div>
                      <div className="text-sm text-muted-foreground">Start a translation project</div>
                    </div>
                  </div>
                </Button>
              </Link>
              
              <Link href="/languages">
                <Button variant="outline" className="w-full justify-start h-auto p-4">
                  <div className="flex items-center gap-3">
                    <div className="p-2 bg-green-100 rounded">
                      <Globe className="h-4 w-4 text-green-600" />
                    </div>
                    <div className="text-left">
                      <div className="font-medium">Manage Languages</div>
                      <div className="text-sm text-muted-foreground">Add or edit languages</div>
                    </div>
                  </div>
                </Button>
              </Link>
              
              <Button variant="outline" className="w-full justify-start h-auto p-4">
                <div className="flex items-center gap-3">
                  <div className="p-2 bg-yellow-100 rounded">
                    <AlertTriangle className="h-4 w-4 text-yellow-600" />
                  </div>
                  <div className="text-left">
                    <div className="font-medium">Pending Reviews</div>
                    <div className="text-sm text-muted-foreground">{stats.pending_reviews} awaiting approval</div>
                  </div>
                </div>
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>
    </AppLayout>
  );
}
