import ContentCopyIcon from "@mui/icons-material/ContentCopy";
import { Button } from "@mui/material";
import type { ReactNode } from "react";
import type { JSX } from "react/jsx-runtime";

export interface CopyButtonProps {
	readonly content: string | (() => string);
	readonly withoutIcon?: boolean;
	readonly children?: ReactNode;
}

async function copy(content: CopyButtonProps["content"]): Promise<void> {
	const text = typeof content === "function" ? content() : content;

	return navigator.clipboard.writeText(text);
}

export function CopyButton(props: CopyButtonProps): JSX.Element {
	const { content, withoutIcon, children } = props;
	return (
		<Button
			type="button"
			aria-label="コピー"
			sx={{ gap: 1 }}
			onClick={async () => {
				await copy(content);
			}}
		>
			{!withoutIcon && <ContentCopyIcon />}
			{children}
		</Button>
	);
}
