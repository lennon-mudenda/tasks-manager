# Task Manager

A lightweight, prioritised task management application built with
Laravel, React and Inertia.js. Since I used a React Starter Kit which came with some base components and tests and php code I continued on from there.

## Features

### Task Management

- Create, edit and delete tasks.
- Reorder tasks using drag and drop.
- Automatically recalculate task priorities.
- Load tasks progressively using infinite scrolling.

### Project Management

- Optionally assign tasks to projects.
- Filter tasks by project.
- Search existing projects using a searchable dropdown.
- Create new projects directly from the dropdown.
- Maintain independent task priorities for each project.

### Authentication

- User registration and authentication.
- User-specific task and project management.

## Technology Stack

- PHP / Laravel
- React / TypeScript
- Inertia.js
- Tailwind CSS
- Radix UI
- TanStack Query
- dnd-kit
- MySQL
- Docker
- Pest

## Project Setup

### Prerequisites

- Docker
- Docker Compose
- Make (optional)

### Installation

1. Copy the environment configuration file.

   ```shell
   cp .env.example .env
   ```

2. Update the database credentials in your `.env` file.

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=mysql
   DB_PORT=3306
   DB_DATABASE=tasks_db
   DB_USERNAME=tasks_user
   DB_PASSWORD=tasks_pass
   ```

3. Start the Docker containers.

   ```shell
   make up

   # Alternatively
   docker compose --env-file .env up -d
   ```

4. Generate the application key if it has not already been generated.

   ```shell
   docker exec tasks_app php artisan key:generate
   ```

5. Run the database migrations.

   ```shell
   make migrate

   # Alternatively
   docker exec tasks_app php artisan migrate
   ```

6. Access the application at http://localhost:8000.

7. Register an account and start managing your tasks.

### Available Services

| Service     | URL                   |
|-------------|-----------------------|
| Application | http://localhost:8000 |
| Mailpit     | http://localhost:8025 |

Mailpit is available for viewing emails sent by the application
during local development. You will need it to verify your email before you can start using the app.

## Testing

The application uses Pest for automated testing.

The test suite covers:

- Task CRUD operations.
- Automatic priority assignment.
- Task reordering and priority rebalancing.
- Pagination and project filtering.
- Project creation and duplicate prevention.
- Request validation.
- Authentication and authorisation.

Run the complete test suite:

```shell
docker exec tasks_app php artisan test
```

Run task management tests only:

```shell
docker exec tasks_app php artisan test --filter=TaskTest
```

Run project management tests only:

```shell
docker exec tasks_app php artisan test --filter=ProjectTest
```

Ensure the dedicated MySQL testing database is created and configured
before running the test suite.

## Stopping the Application

```shell
docker compose down
```

## Production Deployment

The application can be deployed to any Linux server that supports
Docker and Docker Compose.

### Server Requirements

- Linux server (Ubuntu recommended)
- Docker and Docker Compose
- Domain name (recommended)
- Reverse proxy with HTTPS support

### Deployment Steps

1. Clone the repository.

   ```shell
   git clone git@github.com:lennon-mudenda/tasks-manager.git
   
   # Or 
   
   git clone https://github.com/lennon-mudenda/tasks-manager.git
   
   cd task-manager
   ```

2. Create the environment configuration.

   ```shell
   cp .env.example .env
   ```

3. Configure the production environment.

   ```dotenv
   APP_NAME="Task Manager"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://tasks.example.com

   DB_CONNECTION=mysql
   DB_HOST=mysql
   DB_PORT=3306
   DB_DATABASE=tasks_db
   DB_USERNAME=tasks_user
   DB_PASSWORD=<secure-password>
   ```

   Configure a production SMTP provider if email verification
   or password resets are required.

4. Build and start the production containers.

   ```shell
   docker compose up -d --build
   ```

5. Generate and persist an application key if one has not already
   been configured.

   ```shell
   docker exec tasks_app php artisan key:generate --show
   ```

   Store the generated value as APP_KEY in the production environment
   and apply the updated environment configuration to the container.

6. Run database migrations.

   ```shell
   docker exec tasks_app php artisan migrate --force
   ```

7. Optimise the Laravel application.

   ```shell
   docker exec tasks_app php artisan optimize
   ```

8. Configure HTTPS and point your domain to the server.

9. Access the application through your configured domain.

### Updating an Existing Deployment

Back up the database before applying updates.

```shell
git pull
docker compose up -d --build

docker exec tasks_app php artisan migrate --force
docker exec tasks_app php artisan optimize:clear
docker exec tasks_app php artisan optimize
```

### Production Security

- Disable application debugging.
- Use strong database credentials.
- Enable HTTPS.
- Never expose MySQL directly to the internet.
- Disable Mailpit in production.
- Keep the application key and environment credentials secure.
- Maintain regular database backups.
- Do not commit production environment files to version control.
