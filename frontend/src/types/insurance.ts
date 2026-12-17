export type PolicyType = 'auto' | 'home' | 'life' | 'health' | 'business';

export type PolicyStatus = 'active' | 'pending' | 'cancelled' | 'expired';

export type ClaimStatus = 'open' | 'in_review' | 'approved' | 'rejected';

export interface Broker {
  id: number;
  name: string;
  email: string;
}

export interface Claim {
  id: number;
  insurance_policy_id: number;
  claim_number: string;
  description: string;
  claimed_amount: number;
  status: ClaimStatus;
  reported_at: string;
  created_at: string;
}

export interface InsurancePolicy {
  id: number;
  user_id: number;
  policy_number: string;
  holder_name: string;
  type: PolicyType;
  premium_amount: number;
  status: PolicyStatus;
  effective_date: string;
  expiration_date: string;
  claims: Claim[];
  created_at: string;
  updated_at: string;
}

export interface CreatePolicyPayload {
  policy_number: string;
  holder_name: string;
  type: PolicyType;
  premium_amount: number;
  status: PolicyStatus;
  effective_date: string;
  expiration_date: string;
  initial_claim_description: string;
  initial_claim_amount: number;
}

export interface CreateClaimPayload {
  description: string;
  claimed_amount: number;
  status?: ClaimStatus;
}

export interface LoginPayload {
  email: string;
  password: string;
}

export interface LoginResponse {
  token: string;
  broker: Broker;
}

export interface BrokerMeResponse {
  broker: Broker;
}

export interface ApiCollectionResponse<T> {
  data: T[];
}

export interface ApiItemResponse<T> {
  data: T;
}

export type ValidationErrors = Record<string, string[]>;

export interface LaravelValidationErrorResponse {
  message: string;
  errors: ValidationErrors;
}

export interface LaravelErrorResponse {
  message: string;
}
