import ContentCopyIcon from '@mui/icons-material/ContentCopy';
import { Button } from "@mui/material";
import type { JSX } from "react/jsx-runtime";

export interface CopyButtonProps {
	readonly content: string | (() => string);
	readonly children?: JSX.Element | string;
}

export function CopyButton(props: CopyButtonProps): JSX.Element {
	return (
		<Button
		type="button"
			onClick={async () => {
				const text = typeof props.content === "function" ? props.content() : props.content;

				await navigator.clipboard.writeText(
					text
				);
			}}
		>
			{props.children ?? <ContentCopyIcon />}
		</Button>
	);
}
