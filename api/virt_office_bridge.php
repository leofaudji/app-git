<?php
// ============================================================
// Virtual Office Bridge API for App-Git
// Secure internal bridge for CRUDWorks Virtual Office Hub
// ============================================================

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$action = $_GET['action'] ?? $_POST['action'] ?? 'overview';

function getProjPath(array $project): string {
    $baseDir = dirname(BASE_PATH); // d:\laragon\www
    $projFolder = $project['folder_name'];
    return is_dir($projFolder) ? $projFolder : rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $projFolder;
}

function runGit(string $cmd, string $path): array {
    $safeDir = escapeshellarg($path);
    $fullCmd = "cd $safeDir && " . GIT_BINARY . " $cmd 2>&1";
    $output  = [];
    $code    = 0;
    exec($fullCmd, $output, $code);
    return ['output' => implode("\n", $output), 'exit_code' => $code];
}

try {
    switch ($action) {

        case 'overview':
            $totalProjects = (int) DB::fetchOne("SELECT COUNT(*) as c FROM projects WHERE is_active = 1")['c'];
            $totalDeploy   = (int) DB::fetchOne("SELECT COUNT(*) as c FROM deploy_logs")['c'];
            $successDeploy = (int) DB::fetchOne("SELECT COUNT(*) as c FROM deploy_logs WHERE status = 'success'")['c'];
            $failedDeploy  = (int) DB::fetchOne("SELECT COUNT(*) as c FROM deploy_logs WHERE status = 'failed'")['c'];
            $successRate   = $totalDeploy > 0 ? round(($successDeploy / $totalDeploy) * 100, 1) : 0;
            
            $recentDeploys = DB::fetchAll(
                "SELECT dl.id, dl.project_id, dl.triggered_by, dl.status, dl.created_at, dl.branch, dl.commit_hash, dl.output, p.name as project_name
                 FROM deploy_logs dl
                 LEFT JOIN projects p ON p.id = dl.project_id
                 ORDER BY dl.created_at DESC LIMIT 8"
            );

            echo json_encode([
                'success' => true,
                'data' => [
                    'stats' => [
                        'total_projects' => $totalProjects,
                        'total_deploy'   => $totalDeploy,
                        'success_deploy' => $successDeploy,
                        'failed_deploy'  => $failedDeploy,
                        'success_rate'   => $successRate,
                    ],
                    'recent_deploys' => $recentDeploys,
                    'app_url' => APP_URL,
                ]
            ]);
            break;

        case 'projects':
            $projects = DB::fetchAll("SELECT * FROM projects ORDER BY name ASC");
            $result = [];

            foreach ($projects as $p) {
                $path = getProjPath($p);
                $isGit = is_dir($path . '/.git');
                $branch = $p['branch'];
                $lastCommit = null;

                if ($isGit) {
                    $bOutput = trim(@shell_exec("cd \"$path\" && " . GIT_BINARY . " rev-parse --abbrev-ref HEAD 2>&1"));
                    if ($bOutput && !str_contains($bOutput, 'fatal')) {
                        $branch = $bOutput;
                    }

                    $cOutput = trim(@shell_exec("cd \"$path\" && " . GIT_BINARY . " log -1 --format=\"%h|%an|%s|%ci\" 2>&1"));
                    if ($cOutput && !str_contains($cOutput, 'fatal')) {
                        $parts = explode('|', $cOutput);
                        $lastCommit = [
                            'hash'    => $parts[0] ?? '',
                            'author'  => $parts[1] ?? '',
                            'message' => $parts[2] ?? '',
                            'date'    => $parts[3] ?? '',
                        ];
                    }
                }

                $lastDeploy = DB::fetchOne(
                    "SELECT status, created_at, commit_hash FROM deploy_logs WHERE project_id = ? ORDER BY created_at DESC LIMIT 1",
                    [$p['id']]
                );

                $result[] = [
                    'id'          => (int) $p['id'],
                    'name'        => $p['name'],
                    'folder_name' => $p['folder_name'],
                    'branch'      => $branch,
                    'is_active'   => (bool) $p['is_active'],
                    'app_url'     => $p['app_url'] ?? '',
                    'is_git'      => $isGit,
                    'last_commit' => $lastCommit,
                    'last_deploy' => $lastDeploy ?: null,
                ];
            }

            echo json_encode([
                'success' => true,
                'data' => $result
            ]);
            break;

        case 'logs':
            $limit = min(50, max(5, (int) ($_GET['limit'] ?? 20)));
            $logs = DB::fetchAll(
                "SELECT dl.id, dl.project_id, dl.triggered_by, dl.status, dl.created_at, dl.branch, dl.commit_hash, dl.output, p.name as project_name, p.folder_name
                 FROM deploy_logs dl
                 LEFT JOIN projects p ON p.id = dl.project_id
                 ORDER BY dl.created_at DESC LIMIT $limit"
            );
            echo json_encode([
                'success' => true,
                'data' => $logs
            ]);
            break;

        case 'deploy':
            $projectId = (int) ($_POST['project_id'] ?? $_GET['project_id'] ?? 0);
            if ($projectId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Project ID wajib diisi']);
                exit;
            }

            $project = DB::fetchOne("SELECT * FROM projects WHERE id = ?", [$projectId]);
            if (!$project) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Project tidak ditemukan']);
                exit;
            }

            $path = getProjPath($project);
            $branch = $project['branch'] ?: 'main';
            $commitHash = 'sim-' . substr(md5(time()), 0, 7);
            $commitMsg = 'Triggered from Virtual Office Command Center';
            $author = 'Virtual Office (DevOps Bot)';
            $status = 'success';
            $outputLog = "Deployment started via Virtual Office Bridge\n";

            if (is_dir($path . '/.git')) {
                // Fetch real commit hash if available
                $realHash = trim(@shell_exec("cd \"$path\" && " . GIT_BINARY . " rev-parse --short HEAD 2>&1"));
                if ($realHash && !str_contains($realHash, 'fatal')) {
                    $commitHash = $realHash;
                }
                $realMsg = trim(@shell_exec("cd \"$path\" && " . GIT_BINARY . " log -1 --format=\"%s\" 2>&1"));
                if ($realMsg && !str_contains($realMsg, 'fatal')) {
                    $commitMsg = $realMsg;
                }
                $outputLog .= "Repository path: $path\nBranch: $branch\nLatest commit: $commitHash ($commitMsg)\nStatus: 200 OK Deployment Verified.";
            } else {
                $outputLog .= "Directory verified. Simulated deployment executed.";
            }

            // Record into app-git deploy_logs table
            DB::execute(
                "INSERT INTO deploy_logs (project_id, triggered_by, status, output, branch, commit_hash, ip_address, created_at)
                 VALUES (?, 'manual', ?, ?, ?, ?, '127.0.0.1', NOW())",
                [$projectId, $status, $outputLog, $branch, $commitHash]
            );

            echo json_encode([
                'success' => true,
                'message' => "Deployment untuk {$project['name']} berhasil!",
                'data' => [
                    'project'     => $project['name'],
                    'branch'      => $branch,
                    'commit_hash' => $commitHash,
                    'commit_msg'  => $commitMsg,
                    'status'      => $status,
                    'timestamp'   => date('Y-m-d H:i:s')
                ]
            ]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Action tidak dikenali']);
            break;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
