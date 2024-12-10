import concurrently from 'concurrently';
concurrently(
  [
    { command: 'php artisan serve --port=9000', name: 'server' },
    { command: 'npm run dev', name: 'frontend' },
    { command: 'expose share --subdomain=smartcart localhost:9000', name: 'expose' },
    { command: 'php artisan queue:listen', name: 'worker' },
    { command: 'php artisan schedule:work', name: 'scheduler' },
  ],
  {
    prefix: 'time',
    restartTries: 0,
    prefixColors: "auto"
  },
);