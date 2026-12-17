import { Link } from '@inertiajs/vue3';
import {
  Component,
  FunctionalComponent,
  HTMLAttributes,
  VNodeProps,
} from 'vue';

export type ArticleFaq = {
  question: string;
  answer: string;
};

export type HomeHoverItem = {
  title: string;
  link: string;
  image: string;
  header_image_alt_text?: string;
  square_image?: string;
  type?: 'Blog' | 'Recipe';
  date?: string;
  nutrition?: {
    calories: number;
    servings: string;
    portion_size: string;
  };
};

export type FormItem = {
  value: string | number;
  label: string;
};

export type SelectBoxItem = FormItem & {
  disabled?: boolean;
};

export type CheckboxItem = SelectBoxItem & {
  checked?: boolean;
  groupBy?: string;
  originalIndex?: number;
};

export type Honeypot = {
  enabled: boolean;
  nameFieldName: string;
  validFromFieldName: string;
  encryptedValidFrom: string;
};

export type Comment = {
  name: string;
  comment: string;
  published: string;
  reply?: CommentReply;
};

export type CommentReply = {
  comment: string;
  published: string;
};

export type HeadingBackLink = {
  label: string;
  href: string;
  position?: 'top' | 'bottom';
  direction?: 'left' | 'center' | 'right';
};

export type HeadingCustomLink = HeadingBackLink & {
  classes: string | string[];
  icon?: CustomComponent;
  iconPosition?: 'left' | 'right';
  newTab?: boolean;
};

export type CoeliacButtonProps = {
  label?: string;
  theme?: 'primary' | 'faded' | 'secondary' | 'light' | 'negative' | 'ghost';
  size?: 'sm' | 'md' | 'lg' | 'xl' | 'xxl';
  bold?: boolean;
  as?: typeof Link | 'button' | 'a';
  type?: 'submit' | 'button';
  href?: string;
  icon?: CustomComponent;
  iconPosition?: 'left' | 'right' | 'center';
  loading?: boolean;
  classes?: string;
  disabled?: boolean;
  iconOnly?: boolean;
  target?: string;
  iconClasses?: string;
  labelClasses?: string;
};

export type CustomComponent =
  | string
  | false
  | FunctionalComponent<HTMLAttributes & VNodeProps>
  | Component
  | Record<string, unknown>
  | (() => void);
