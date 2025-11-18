const workerCount = 4;          // <-- change this number
const base = {
  script: 'php',
  args: 'yii queue/listen',
  cwd: __dirname,
  max_memory_restart: '500M',
  restart_delay: 4000,
  kill_timeout: 5000,
  watch: false,
  error_file: './runtime/logs/pm2-err.log',
  out_file: './runtime/logs/pm2-out.log',
  log_file: './runtime/logs/pm2-combined.log',
  time: true,
  env: { YII_ENV: 'prod', YII_DEBUG: 'false' }
};

module.exports = {
  apps: Array.from({ length: workerCount }, (_, i) => ({
    ...base,
    name: `yii-queue-${String(i + 1).padStart(2, '0')}`
  }))
};
