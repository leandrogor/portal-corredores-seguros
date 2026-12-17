import type {
  LaravelErrorResponse,
  LaravelValidationErrorResponse,
  ValidationErrors,
} from '../types/insurance';

const API_BASE_URL: string =
  import.meta.env.VITE_API_URL?.replace(/\/$/, '') || '/api';

export class ApiError extends Error {
  public readonly status: number;
  public readonly validationErrors: ValidationErrors;

  constructor(
    status: number,
    message: string,
    validationErrors: ValidationErrors = {},
  ) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.validationErrors = validationErrors;
  }
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null;
}

function isValidationErrorResponse(
  payload: unknown,
): payload is LaravelValidationErrorResponse {
  if (!isRecord(payload)) {
    return false;
  }

  if (typeof payload.message !== 'string' || !isRecord(payload.errors)) {
    return false;
  }

  return Object.values(payload.errors).every(
    (messages) =>
      Array.isArray(messages) &&
      messages.every((item) => typeof item === 'string'),
  );
}

function isErrorResponse(payload: unknown): payload is LaravelErrorResponse {
  return isRecord(payload) && typeof payload.message === 'string';
}

interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  token?: string | null;
  body?: unknown;
  signal?: AbortSignal;
}

export async function apiRequest<T>(
  endpoint: string,
  options: RequestOptions = {},
): Promise<T> {
  const { method = 'GET', token = null, body, signal } = options;

  const headers: Record<string, string> = {
    Accept: 'application/json',
  };

  if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
  }

  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  const response = await fetch(`${API_BASE_URL}${endpoint}`, {
    method,
    headers,
    body: body !== undefined ? JSON.stringify(body) : undefined,
    signal,
  });

  if (response.status === 204) {
    return undefined as T;
  }

  let parsedBody: unknown = null;
  const contentType = response.headers.get('content-type') ?? '';
  if (contentType.includes('application/json')) {
    parsedBody = await response.json();
  }

  if (!response.ok) {
    if (response.status === 422 && isValidationErrorResponse(parsedBody)) {
      throw new ApiError(422, parsedBody.message, parsedBody.errors);
    }

    const message = isErrorResponse(parsedBody)
      ? parsedBody.message
      : `Error HTTP ${response.status} al comunicarse con la API.`;

    throw new ApiError(response.status, message);
  }

  return parsedBody as T;
}
